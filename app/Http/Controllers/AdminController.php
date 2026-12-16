<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Code;
use App\Models\User;
use App\Models\Claim;
use App\Mail\CodeAssigned;
use App\Mail\OrderPickedUp;
use App\Mail\OrderReadyForPickup;
use App\Models\MailTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class AdminController extends Controller
{
    /** Statussen waarbij de klant een mail krijgt, met de bijbehorende mailtekst. */
    public const STATUS_MAILS = [
        'ready_for_pickup' => 'order-ready',
        'picked_up' => 'order-picked-up',
    ];

    public function dashboard()
    {
        // Bestellingen (claims gegroepeerd per bestelnummer), filterbaar op status
        $statusFilter = request('status', 'open');
        $ordersQuery = Claim::with('product')->latest()->orderByDesc('id');
        if ($statusFilter === 'open') {
            $ordersQuery->whereIn('status', ['claimed', 'ready_for_pickup']);
        } elseif (array_key_exists($statusFilter, Claim::STATUSES)) {
            $ordersQuery->where('status', $statusFilter);
        } else {
            $statusFilter = 'all';
        }
        $orders = $ordersQuery->take(500)->get()
            ->groupBy(fn ($c) => $c->orderId())
            ->take(100);

        $statusCounts = Claim::selectRaw('status, count(distinct coalesce(order_ref, cast(id as varchar(20)))) as total')
            ->groupBy('status')->pluck('total', 'status');

        $pickupLocation = config('admin.pickup_location');

        // Bewerkers zien alleen de bestellingen
        if (!auth()->user()->isAdmin()) {
            return view('admin.dashboard', compact('orders', 'statusFilter', 'statusCounts', 'pickupLocation'));
        }

        $productsCount = Product::count();
        $availableProductsCount = Product::claimable()->count();
        $codesCount = Code::count();
        $usedCodesCount = Code::where('used', true)->count();
        $usersCount = User::count();
        $claimsCount = Claim::count();

        $recentClaims = Claim::with(['user', 'product', 'code'])->latest()->take(10)->get();
        $recentCodes = Code::with(['assignedUser', 'usedByUser', 'claim'])->availableFirst()->take(6)->get();
        $recentProducts = Product::latest()->take(6)->get();

        return view('admin.dashboard', compact(
            'productsCount',
            'availableProductsCount',
            'codesCount',
            'usedCodesCount',
            'usersCount',
            'claimsCount',
            'recentClaims',
            'recentCodes',
            'recentProducts',
            'orders',
            'statusFilter',
            'statusCounts',
            'pickupLocation'
        ));
    }

    /**
     * Status van een hele bestelling aanpassen (admin + bewerker).
     * Bij "Klaar om op te halen" krijgt de klant een mail met de ophaallocatie.
     * Bij "Opgehaald" krijgt de klant een bevestiging.
     * Met het vinkje "edit_mail" wordt de mail eerst getoond; de status verandert dan pas bij versturen.
     */
    public function updateOrderStatus(Request $request, string $orderRef)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:' . implode(',', array_keys(Claim::STATUSES))],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'status.in' => 'Ongeldige status.',
        ]);

        $claims = $this->orderClaims($orderRef);

        if ($claims->isEmpty()) {
            return back()->with('error', 'Bestelling niet gevonden.');
        }

        $newStatus = $validated['status'];
        $template = self::STATUS_MAILS[$newStatus] ?? null;
        $hadStatus = $this->allHaveStatus($claims, $newStatus);
        $sendsMail = $template && !$hadStatus;

        if ($sendsMail && $request->boolean('edit_mail')) {
            return redirect()->route('admin.orders.mail', array_filter([
                'orderRef' => $orderRef,
                'status' => $newStatus,
                'note' => $validated['note'] ?? null,
            ]));
        }

        // Verstuurd vanaf het bewerkscherm: alleen deze mail krijgt de aangepaste tekst
        $fromEditor = $template && $request->has('subject');
        if ($fromEditor && $hadStatus) {
            return $this->alreadyHasStatus($newStatus);
        }
        $texts = $fromEditor ? MailTemplate::validator($request->all(), $template)->validate() : null;
        $done = fn () => $fromEditor ? redirect()->route('admin.dashboard') : back();

        Claim::whereIn('id', $claims->pluck('id'))->update(['status' => $newStatus]);

        $label = Claim::labelFor($newStatus);
        $first = $claims->first();

        if ($sendsMail) {
            try {
                Mail::to($first->user_email)->send($this->statusMail($newStatus, $claims, $validated['note'] ?? null, $texts));
            } catch (\Throwable $e) {
                report($e);
                return $done()->with('error', "Status is aangepast naar \"{$label}\", maar de e-mail naar {$first->user_email} kon niet worden verstuurd. Controleer de mailinstellingen.");
            }

            return $done()->with('success', "Bestelling van {$first->user_name} staat op \"{$label}\". Er is een e-mail gestuurd naar {$first->user_email}.");
        }

        return back()->with('success', "Bestelling van {$first->user_name} staat op \"{$label}\".");
    }

    /** De mail van één bestelling bekijken en aanpassen voordat die verstuurd wordt. */
    public function editOrderMail(Request $request, string $orderRef)
    {
        $claims = $this->orderClaims($orderRef);
        if ($claims->isEmpty()) {
            return redirect()->route('admin.dashboard')->with('error', 'Bestelling niet gevonden.');
        }
        $status = $this->mailStatus($request);
        if ($this->allHaveStatus($claims, $status)) {
            return $this->alreadyHasStatus($status);
        }

        // Variabelen alvast invullen, zodat je de tekst ziet zoals de klant die krijgt
        $first = $claims->first();
        $texts = array_map(fn ($text) => MailTemplate::replaceVariables($text, [
            'naam' => $first->user_name,
            'locatie' => config('admin.pickup_location'),
            'openingstijden' => config('admin.pickup_hours'),
            'bestelling_id' => $first->orderId(),
        ]), MailTemplate::texts(self::STATUS_MAILS[$status]));

        return view('admin.orders.mail', [
            'orderRef' => $orderRef,
            'first' => $first,
            'texts' => $texts,
            'note' => $request->query('note'),
            'status' => $status,
            'block' => MailTemplate::TEMPLATES[self::STATUS_MAILS[$status]]['block'],
        ]);
    }

    /** Voorbeeld van de mail van deze bestelling, zonder iets op te slaan of te versturen. */
    public function previewOrderMail(Request $request, string $orderRef)
    {
        $claims = $this->orderClaims($orderRef);
        abort_if($claims->isEmpty(), 404);

        $status = $this->mailStatus($request);
        $validator = MailTemplate::validator($request->all(), self::STATUS_MAILS[$status]);
        if ($validator->fails()) {
            return response('<p style="font-family: Arial; color: #991b1b;">' . implode('<br>', array_map('e', $validator->errors()->all())) . '</p>');
        }

        return $this->statusMail($status, $claims, $request->string('note')->limit(500, '')->toString(), $validator->validated());
    }

    /** Alle producten van een bestelling; "C12" is een oude claim zonder bestelnummer. */
    private function orderClaims(string $orderRef)
    {
        return str_starts_with($orderRef, 'C') && ctype_digit(substr($orderRef, 1))
            ? Claim::whereNull('order_ref')->where('id', (int) substr($orderRef, 1))->get()
            : Claim::where('order_ref', $orderRef)->get();
    }

    private function allHaveStatus($claims, string $status): bool
    {
        return $claims->every(fn ($c) => $c->status === $status);
    }

    private function alreadyHasStatus(string $status)
    {
        return redirect()->route('admin.dashboard')->with('error', 'Deze bestelling stond al op "' . Claim::labelFor($status) . '". Er is geen nieuwe e-mail verstuurd.');
    }

    /** Status waarvoor de mail bewerkt wordt; standaard "Klaar om op te halen". */
    private function mailStatus(Request $request): string
    {
        $status = $request->input('status', 'ready_for_pickup');
        abort_unless(is_string($status) && isset(self::STATUS_MAILS[$status]), 404);

        return $status;
    }

    private function statusMail(string $status, $claims, ?string $note, ?array $texts = null): OrderReadyForPickup|OrderPickedUp
    {
        if ($status === 'picked_up') {
            return new OrderPickedUp($claims->first()->user_name, $claims, $texts);
        }

        return new OrderReadyForPickup(
            $claims->first()->user_name,
            $claims,
            config('admin.pickup_location'),
            config('admin.pickup_hours'),
            $note,
            $texts,
        );
    }

    /** Validatie voor aanmaken en bewerken van een product. Een afbeelding is een URL of een upload. */
    private function validateProduct(Request $request): array
    {
        // Externe URL, of een eerder geüploade afbeelding (pad onder uploads/products/)
        $imageRef = function ($attribute, $value, $fail) {
            if ($value !== null && $value !== '' && !Product::isUpload($value)
                && !filter_var($value, FILTER_VALIDATE_URL)) {
                $fail('Vul een geldige afbeeldings-URL in of upload een afbeelding.');
            }
        };
        $file = 'nullable|file|mimes:jpg,jpeg,png,webp,gif|max:5120';

        return $request->validate([
            'name_nl' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'description' => 'required|string',
            'image' => ['nullable', 'required_without:image_file', 'string', 'max:255', $imageRef],
            'image_file' => $file,
            'colors' => 'required|string',
            'sizes' => 'nullable|string',
            'tag' => 'nullable|string|max:50',
            'color_images' => 'nullable|array',
            'color_images.*' => ['nullable', 'string', 'max:255', $imageRef],
            'color_image_files' => 'nullable|array',
            'color_image_files.*' => $file,
        ], [
            'image.required_without' => 'Kies een hoofdafbeelding: upload een bestand of vul een URL in.',
            'image_file.mimes' => 'De afbeelding moet een JPG, PNG, WEBP of GIF zijn.',
            'image_file.max' => 'De afbeelding mag maximaal 5 MB zijn.',
            'color_image_files.*.mimes' => 'Afbeeldingen per kleur moeten een JPG, PNG, WEBP of GIF zijn.',
            'color_image_files.*.max' => 'Afbeeldingen per kleur mogen maximaal 5 MB zijn.',
        ]);
    }

    /** Slaat een geüpload bestand op in public/uploads/products en geeft het pad terug. */
    private function storeUpload(\Illuminate\Http\UploadedFile $file): string
    {
        $name = \Illuminate\Support\Str::random(24) . '.' . ($file->guessExtension() ?: 'jpg');
        $file->move(public_path(Product::UPLOAD_DIR), $name);

        return Product::UPLOAD_DIR . '/' . $name;
    }

    /** Hoofdafbeelding: een nieuwe upload gaat voor op de URL. */
    private function mainImage(Request $request): string
    {
        return $request->hasFile('image_file')
            ? $this->storeUpload($request->file('image_file'))
            : trim($request->input('image'));
    }

    /** Afbeelding per kleur (upload gaat voor op URL); alleen kleuren die nog in de lijst staan. */
    private function colorImages(Request $request, array $colors): ?array
    {
        $input = (array) $request->input('color_images', []);
        $files = (array) $request->file('color_image_files', []);
        $images = [];
        foreach ($colors as $color) {
            if (($files[$color] ?? null) instanceof \Illuminate\Http\UploadedFile) {
                $images[$color] = $this->storeUpload($files[$color]);
                continue;
            }
            $url = trim((string) ($input[$color] ?? ''));
            if ($url !== '') {
                $images[$color] = $url;
            }
        }
        return $images ?: null;
    }

    /** Alle afbeeldingspaden van een product (hoofd + per kleur). */
    private function productImagePaths(Product $product): array
    {
        return array_values(array_filter(array_merge([$product->image], array_values($product->color_images ?? []))));
    }

    /** Verwijdert geüploade bestanden die door geen enkel product meer gebruikt worden. */
    private function deleteUnusedUploads(array $paths): void
    {
        foreach (array_unique($paths) as $path) {
            if (!Product::isUpload($path)) {
                continue;
            }
            $inUse = Product::all()->contains(fn ($p) => in_array($path, $this->productImagePaths($p), true));
            if (!$inUse && is_file($full = public_path($path))) {
                @unlink($full);
            }
        }
    }

    public function products()
    {
        $products = Product::latest()->paginate(15);
        return view('admin.products.index', compact('products'));
    }

    public function createProduct()
    {
        return view('admin.products.create');
    }

    public function storeProduct(Request $request)
    {
        $validated = $this->validateProduct($request);

        $colorsArray = array_values(array_filter(array_map('trim', explode(',', $validated['colors']))));
        $sizesArray = !empty($validated['sizes'])
            ? array_values(array_filter(array_map('trim', explode(',', $validated['sizes']))))
            : null;

        $product = Product::create([
            'name' => $validated['name_nl'],
            'name_nl' => $validated['name_nl'],
            'category' => $validated['category'],
            'description' => $validated['description'],
            'image' => $this->mainImage($request),
            'color_images' => $this->colorImages($request, $colorsArray),
            'colors' => $colorsArray,
            'sizes' => $sizesArray,
            'tag' => $validated['tag'] ?? null,
        ]);
        $product->syncVariants();

        // Direct door naar de voorraad per kleur/maat
        return redirect()->route('admin.products.stock.edit', $product->id)
            ->with('success', 'Product aangemaakt! Vul nu de voorraad per kleur en maat in.');
    }

    public function editProduct($id)
    {
        $product = Product::findOrFail($id);
        return view('admin.products.edit', compact('product'));
    }

    public function updateProduct(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $validated = $this->validateProduct($request);
        $oldImages = $this->productImagePaths($product);

        $colorsArray = array_values(array_filter(array_map('trim', explode(',', $validated['colors']))));
        $sizesArray = !empty($validated['sizes'])
            ? array_values(array_filter(array_map('trim', explode(',', $validated['sizes']))))
            : null;

        $product->update([
            'name' => $validated['name_nl'],
            'name_nl' => $validated['name_nl'],
            'category' => $validated['category'],
            'description' => $validated['description'],
            'image' => $this->mainImage($request),
            'color_images' => $this->colorImages($request, $colorsArray),
            'colors' => $colorsArray,
            'sizes' => $sizesArray,
            'tag' => $validated['tag'] ?? null,
        ]);
        // Nieuwe kleuren/maten krijgen voorraad 0, verwijderde kleuren/maten verdwijnen
        $product->syncVariants();

        // Geüploade afbeeldingen die niet meer gebruikt worden opruimen
        $this->deleteUnusedUploads(array_diff($oldImages, $this->productImagePaths($product->fresh())));

        return redirect()->route('admin.products.index')->with('success', 'Product succesvol bijgewerkt!');
    }

    /** Voorraad per kleur/maat bekijken en aanpassen. */
    public function editStock($id)
    {
        $product = Product::findOrFail($id);
        $product->syncVariants(); // voor de zekerheid: elke combinatie heeft een regel

        return view('admin.products.stock', compact('product'));
    }

    public function updateStock(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        $request->validate([
            'stock' => 'array',
            'stock.*' => 'nullable|integer|min:0|max:1000000',
        ], [
            'stock.*.integer' => 'Voorraad moet een heel getal zijn.',
            'stock.*.min' => 'Voorraad kan niet negatief zijn.',
        ]);

        // Lege velden tellen als 0
        $input = $request->input('stock', []);
        foreach ($product->variants as $variant) {
            if (array_key_exists($variant->id, $input)) {
                $variant->update(['stock' => (int) ($input[$variant->id] ?? 0)]);
            }
        }

        $product->load('variants');
        return redirect()->route('admin.products.stock.edit', $product->id)
            ->with('success', "Voorraad van {$product->name_nl} opgeslagen (totaal {$product->totalStock()} stuks).");
    }

    public function deleteProduct($id)
    {
        $product = Product::findOrFail($id);
        $images = $this->productImagePaths($product);
        $product->delete();
        $this->deleteUnusedUploads($images);

        return redirect()->route('admin.products.index')->with('success', 'Product verwijderd.');
    }

    public function codes(Request $request)
    {
        $filter = $request->get('filter', 'available');
        $query = Code::with(['assignedUser', 'usedByUser', 'claims'])->availableFirst();

        if ($filter === 'used') {
            $query->where('used', true);
        } elseif ($filter === 'available') {
            $query->where('used', false);
        }

        $codes = $query->get();
        $employees = User::where('role', 'employee')->orderBy('name')->get();

        $totalCount = Code::count();
        $availableCount = Code::where('used', false)->count();
        $usedCount = Code::where('used', true)->count();

        return view('admin.codes.index', compact('codes', 'employees', 'filter', 'totalCount', 'availableCount', 'usedCount'));
    }

    public function storeCode(Request $request)
    {
        if (!$request->filled('code')) {
            $request->merge(['code' => Code::generateCode()]);
        }

        $request->validate([
            'code' => ['required', 'string', 'min:4', 'max:20', 'alpha_num', 'unique:codes,code'],
            'max_uses' => ['nullable', 'integer', 'min:1', 'max:100'],
            'assigned_to' => ['nullable', 'exists:users,id'],
        ], [
            'code.required' => 'Vul een code in.',
            'code.alpha_num' => 'De code mag alleen letters en cijfers bevatten.',
            'code.unique' => 'Deze code bestaat al.',
            'max_uses.min' => 'Een code moet minimaal 1 product opleveren.',
            'max_uses.max' => 'Een code kan maximaal 100 producten opleveren.',
        ]);

        $codeStr = strtoupper(trim($request->code));
        $maxUses = (int) ($request->max_uses ?: 1);

        Code::create([
            'code' => $codeStr,
            'max_uses' => $maxUses,
            'assigned_to' => $request->assigned_to ?: null,
            'used' => false,
        ]);

        $suffix = $maxUses === 1 ? '1 product' : "{$maxUses} producten";
        $mail = $this->mailCodes($request->assigned_to, [$codeStr], $maxUses);

        return back()->with([
            'success' => "Code {$codeStr} succesvol aangemaakt (geldig voor {$suffix})!" . $mail['success'],
            'error' => $mail['error'],
        ]);
    }

    /**
     * Mailt nieuwe codes naar de klant aan wie ze gekoppeld zijn.
     * Vrij beschikbare codes (zonder klant) worden niet gemaild.
     */
    private function mailCodes($userId, array $codes, int $maxUses): array
    {
        $user = $userId ? User::find($userId) : null;
        if (!$user) {
            return ['success' => '', 'error' => null];
        }

        try {
            Mail::to($user->email)->send(new CodeAssigned($user->name, $codes, $maxUses));
        } catch (\Throwable $e) {
            report($e);
            return ['success' => '', 'error' => "De e-mail naar {$user->email} kon niet worden verstuurd. Controleer de mailinstellingen."];
        }

        return ['success' => " Er is een e-mail gestuurd naar {$user->email}.", 'error' => null];
    }

    public function storeBulkCodes(Request $request)
    {
        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:100'],
            'max_uses' => ['nullable', 'integer', 'min:1', 'max:100'],
            'assigned_to' => ['nullable', 'exists:users,id'],
        ], [
            'amount.required' => 'Geef aan hoeveel codes je wilt genereren.',
            'amount.integer' => 'Aantal moet een geldig getal zijn.',
            'amount.min' => 'Je moet minimaal 1 code genereren.',
            'amount.max' => 'Je kunt maximaal 100 codes tegelijk genereren.',
            'max_uses.min' => 'Een code moet minimaal 1 product opleveren.',
            'max_uses.max' => 'Een code kan maximaal 100 producten opleveren.',
        ]);

        $amount = (int) $validated['amount'];
        $maxUses = max(1, (int) ($validated['max_uses'] ?? 1));
        $assignedTo = ($validated['assigned_to'] ?? null) ?: null;
        $createdCodes = [];

        for ($i = 0; $i < $amount; $i++) {
            $codeStr = Code::generateCode();
            $code = Code::create([
                'code' => $codeStr,
                'max_uses' => $maxUses,
                'assigned_to' => $assignedTo,
                'used' => false,
            ]);
            $createdCodes[] = $code->code;
        }

        $perCode = $maxUses === 1 ? '1 product' : "{$maxUses} producten";
        $msg = $amount === 1
            ? "1 nieuwe willekeurige code succesvol gegenereerd (geldig voor {$perCode})!"
            : "{$amount} nieuwe willekeurige codes succesvol in één keer gegenereerd (elk geldig voor {$perCode})!";

        $mail = $this->mailCodes($assignedTo, $createdCodes, $maxUses);

        return back()->with([
            'success' => $msg . $mail['success'],
            'error' => $mail['error'],
            'generated_codes' => $createdCodes,
        ]);
    }

    public function deleteCode($id)
    {
        $code = Code::findOrFail($id);
        if ($code->used || $code->uses_count > 0) {
            return back()->with('error', 'Een (deels) gebruikte code kan niet worden verwijderd.');
        }

        $code->delete();
        return back()->with('success', 'Code verwijderd.');
    }
}
