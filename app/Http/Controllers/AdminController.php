<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Code;
use App\Models\User;
use App\Models\Claim;
use App\Mail\CodeAssigned;
use App\Mail\OrderReadyForPickup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class AdminController extends Controller
{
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
            ->groupBy(fn ($c) => $c->order_ref ?? ('C' . $c->id))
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
        $recentCodes = Code::with(['assignedUser', 'usedByUser', 'claim'])->latest()->take(6)->get();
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
     */
    public function updateOrderStatus(Request $request, string $orderRef)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:' . implode(',', array_keys(Claim::STATUSES))],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'status.in' => 'Ongeldige status.',
        ]);

        $claims = str_starts_with($orderRef, 'C') && ctype_digit(substr($orderRef, 1))
            ? Claim::whereNull('order_ref')->where('id', (int) substr($orderRef, 1))->get()
            : Claim::where('order_ref', $orderRef)->get();

        if ($claims->isEmpty()) {
            return back()->with('error', 'Bestelling niet gevonden.');
        }

        $newStatus = $validated['status'];
        $wasReady = $claims->every(fn ($c) => $c->status === 'ready_for_pickup');

        Claim::whereIn('id', $claims->pluck('id'))->update(['status' => $newStatus]);

        $label = Claim::labelFor($newStatus);
        $first = $claims->first();

        if ($newStatus === 'ready_for_pickup' && !$wasReady) {
            try {
                Mail::to($first->user_email)->send(new OrderReadyForPickup(
                    $first->user_name,
                    $claims,
                    config('admin.pickup_location'),
                    config('admin.pickup_hours'),
                    $validated['note'] ?? null,
                ));
            } catch (\Throwable $e) {
                report($e);
                return back()->with('error', "Status is aangepast naar \"{$label}\", maar de e-mail naar {$first->user_email} kon niet worden verstuurd. Controleer de mailinstellingen.");
            }

            return back()->with('success', "Bestelling van {$first->user_name} staat op \"{$label}\". Er is een e-mail gestuurd naar {$first->user_email}.");
        }

        return back()->with('success', "Bestelling van {$first->user_name} staat op \"{$label}\".");
    }

    /** Alleen ingevulde afbeeldingen van kleuren die nog in de kleurenlijst staan bewaren. */
    private function colorImages(Request $request, array $colors): ?array
    {
        $input = (array) $request->input('color_images', []);
        $images = [];
        foreach ($colors as $color) {
            $url = trim((string) ($input[$color] ?? ''));
            if ($url !== '') {
                $images[$color] = $url;
            }
        }
        return $images ?: null;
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
        $validated = $request->validate([
            'name_nl' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'description' => 'required|string',
            'image' => 'required|url|max:255',
            'colors' => 'required|string',
            'sizes' => 'nullable|string',
            'tag' => 'nullable|string|max:50',
            'color_images' => 'nullable|array',
            'color_images.*' => 'nullable|url|max:255',
        ], [
            'color_images.*.url' => 'De afbeelding per kleur moet een geldige URL zijn.',
        ]);

        $colorsArray = array_values(array_filter(array_map('trim', explode(',', $validated['colors']))));
        $sizesArray = !empty($validated['sizes'])
            ? array_values(array_filter(array_map('trim', explode(',', $validated['sizes']))))
            : null;

        $product = Product::create([
            'name' => $validated['name_nl'],
            'name_nl' => $validated['name_nl'],
            'category' => $validated['category'],
            'description' => $validated['description'],
            'image' => $validated['image'],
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

        $validated = $request->validate([
            'name_nl' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'description' => 'required|string',
            'image' => 'required|url|max:255',
            'colors' => 'required|string',
            'sizes' => 'nullable|string',
            'tag' => 'nullable|string|max:50',
            'color_images' => 'nullable|array',
            'color_images.*' => 'nullable|url|max:255',
        ], [
            'color_images.*.url' => 'De afbeelding per kleur moet een geldige URL zijn.',
        ]);

        $colorsArray = array_values(array_filter(array_map('trim', explode(',', $validated['colors']))));
        $sizesArray = !empty($validated['sizes'])
            ? array_values(array_filter(array_map('trim', explode(',', $validated['sizes']))))
            : null;

        $product->update([
            'name' => $validated['name_nl'],
            'name_nl' => $validated['name_nl'],
            'category' => $validated['category'],
            'description' => $validated['description'],
            'image' => $validated['image'],
            'color_images' => $this->colorImages($request, $colorsArray),
            'colors' => $colorsArray,
            'sizes' => $sizesArray,
            'tag' => $validated['tag'] ?? null,
        ]);
        // Nieuwe kleuren/maten krijgen voorraad 0, verwijderde kleuren/maten verdwijnen
        $product->syncVariants();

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
        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Product verwijderd.');
    }

    public function codes(Request $request)
    {
        $filter = $request->get('filter', 'all');
        $query = Code::with(['assignedUser', 'usedByUser', 'claims'])->latest();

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
