<?php

namespace App\Http\Controllers;

use App\Domain\Cart\CartStore;
use App\Domain\Payment\PaymentMethodFactory;
use App\Models\Category;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StaffShift;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/** The register screen. It only gathers data for the view; the rules live in Cart / SaleService. */
class PosController extends Controller
{
    public function __construct(private CartStore $store)
    {
    }

    public function index(Request $request, PaymentMethodFactory $payments): View|RedirectResponse
    {
        // Category tab / filter box: remember the choice, then show a clean URL.
        if ($request->has('cat') || $request->has('q')) {
            if ($request->has('cat')) {
                session(['pos.cat' => (string) $request->query('cat')]);
            }
            if ($request->has('q')) {
                session(['pos.q' => trim((string) $request->query('q'))]);
            }

            return redirect()->route('pos.index', Arr::only($request->query(), ['modal', 'receipt']));
        }

        $cart = $this->store->load();
        $category = session('pos.cat', 'All');
        $search = session('pos.q', '');

        $products = Product::query()->active()->with('category')->orderBy('id')->get()->keyBy('id');
        $categories = Category::query()->whereHas('products', fn ($q) => $q->active())->orderBy('id')->pluck('name');

        $totals = $cart->totals($products->pluck('price', 'id')->all(), (float) config('pos.vat_rate'));
        $tender = $cart->tenderStatus($totals['total']);

        $lineItems = [];
        foreach ($cart->lines() as $productId => $qty) {
            if ($products->has($productId)) {
                $lineItems[] = ['product' => $products[$productId], 'qty' => $qty];
            }
        }

        $quickKeys = $products->filter(function (Product $p) use ($category, $search) {
            $matchCat = $category === 'All' || $p->category?->name === $category;
            $matchText = $search === '' || stripos($p->name, $search) !== false || stripos($p->sku, $search) !== false;

            return $matchCat && $matchText;
        });

        $receipt = null;
        if ($request->filled('receipt')) {
            $candidate = Sale::with(['items', 'payment', 'cashier'])->find((int) $request->query('receipt'));
            $receipt = $candidate && Gate::allows('view', $candidate) ? $candidate : null;
        }

        $user = $request->user();

        return view('pos.index', [
            'cart' => $cart,
            'category' => $category,
            'search' => $search,
            'categories' => $categories,
            'quickKeys' => $quickKeys,
            'lineItems' => $lineItems,
            'totals' => $totals,
            'tender' => $tender,
            'paymentMethods' => $payments->all(),
            'nextTxnNo' => Sale::nextTxnNo(),
            'receipt' => $receipt,
            'todayTotal' => (float) Sale::completed()->where('user_id', $user->id)->whereDate('completed_at', today())->sum('total'),
        ]);
    }

    /**
     * Change who is operating the register: the new operator proves who they are
     * (employee ID or e-mail + password). Not allowed while a sale is in progress,
     * so one sale is never split between two operators.
     */
    public function switchOperator(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string'],
        ]);

        if (!$this->store->load()->isEmpty()) {
            Toast::warn('FINISH OR VOID THE ACTIVE TRANSACTION BEFORE CHANGING OPERATOR');

            return redirect()->route('pos.index');
        }

        $previous = $request->user();
        $field = str_contains($data['login'], '@') ? 'email' : 'employee_id';
        $candidate = User::query()->where($field, $data['login'])->where('is_active', true)->first();

        if (!$candidate || !Hash::check($data['password'], $candidate->password)) {
            Toast::error('OPERATOR ID OR PASSWORD IS INCORRECT');

            return redirect()->route('pos.index', ['modal' => 'operator']);
        }

        if ($candidate->id !== $previous->id) {
            if (Schema::hasTable('staff_shifts')) {
                if ($previous->activeShift) {
                    $previous->activeShift->update([
                        'clocked_out_at' => now(),
                        'notes' => 'Auto-closed on operator switch',
                    ]);
                }

                if (!$candidate->activeShift) {
                    StaffShift::create([
                        'user_id' => $candidate->id,
                        'register_no' => config('pos.register_name', 'REGISTER #01'),
                        'opening_cash' => 0,
                        'clocked_in_at' => now(),
                    ]);
                }
            }

            Auth::login($candidate);
            $request->session()->regenerate();
            $audit->record(
                'operator.changed',
                "Register operator changed from {$previous->name} to {$candidate->name}",
                $candidate,
                ['user_id' => $previous->id],
                ['user_id' => $candidate->id],
                $candidate,
            );
        }

        Toast::ok('OPERATOR: ' . $candidate->operatorLabel());

        return redirect()->route('pos.index');
    }
}