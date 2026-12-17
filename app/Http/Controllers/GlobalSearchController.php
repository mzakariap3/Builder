<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\IncomeSource;
use App\Models\TourismPlace;
use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GlobalSearchController extends Controller
{
    /**
     * Search across navigation shortcuts, transactions, master data, and notifications.
     */
    public function index(Request $request): JsonResponse
    {
        $query = trim((string) $request->input('q', ''));
        $query = mb_substr($query, 0, 100);

        $pages = $this->searchPages($query);

        if ($query === '') {
            return response()->json([
                'query' => '',
                'groups' => [
                    [
                        'key' => 'pages',
                        'label' => __('messages.search_quick_nav'),
                        'items' => array_slice($pages, 0, 5),
                    ],
                ],
            ]);
        }

        $groups = [];

        if ($pages !== []) {
            $groups[] = [
                'key' => 'pages',
                'label' => __('messages.search_group_pages'),
                'items' => array_slice($pages, 0, 4),
            ];
        }

        $transactions = $this->searchTransactions($query);
        if ($transactions !== []) {
            $groups[] = [
                'key' => 'transactions',
                'label' => __('messages.search_group_transactions'),
                'items' => $transactions,
                'footer' => [
                    'label' => __('messages.search_view_all_transactions'),
                    'url' => route('transactions.index', ['search' => $query]),
                ],
            ];
        }

        $masters = $this->searchMasters($query);
        if ($masters !== []) {
            $groups[] = [
                'key' => 'masters',
                'label' => __('messages.search_group_masters'),
                'items' => $masters,
            ];
        }

        $notifications = $this->searchNotifications($request, $query);
        if ($notifications !== []) {
            $groups[] = [
                'key' => 'notifications',
                'label' => __('messages.search_group_notifications'),
                'items' => $notifications,
            ];
        }

        return response()->json([
            'query' => $query,
            'groups' => $groups,
        ]);
    }

    /**
     * Match navigation shortcuts by localized labels and bilingual keywords.
     *
     * @return array<int, array<string, string>>
     */
    private function searchPages(string $query): array
    {
        $catalog = [
            [
                'title' => __('messages.dashboard'),
                'subtitle' => __('messages.financial_overview'),
                'badge' => __('messages.search_badge_page'),
                'url' => route('dashboard'),
                'keywords' => 'dashboard beranda ringkasan overview home grafik chart',
            ],
            [
                'title' => __('messages.add_entry'),
                'subtitle' => __('messages.add_entry_description'),
                'badge' => __('messages.search_badge_action'),
                'url' => route('transactions.create'),
                'keywords' => 'tambah transaksi buat baru add entry create pemasukan pengeluaran input',
            ],
            [
                'title' => __('messages.transactions'),
                'subtitle' => __('messages.review_transactions'),
                'badge' => __('messages.search_badge_page'),
                'url' => route('transactions.index'),
                'keywords' => 'transaksi data keuangan ledger daftar riwayat pemasukan pengeluaran',
            ],
            [
                'title' => __('messages.financial_reports'),
                'subtitle' => __('messages.report_description'),
                'badge' => __('messages.search_badge_page'),
                'url' => route('reports.index'),
                'keywords' => 'laporan keuangan report pdf excel rekap distribusi',
            ],
            [
                'title' => __('messages.master_data'),
                'subtitle' => __('messages.edit_dropdown_data'),
                'badge' => __('messages.search_badge_page'),
                'url' => route('masters.index'),
                'keywords' => 'master data kategori tempat wisata sumber pendapatan dropdown field',
            ],
            [
                'title' => __('messages.notifications'),
                'subtitle' => __('messages.view_all_notifications'),
                'badge' => __('messages.search_badge_page'),
                'url' => route('notifications.index'),
                'keywords' => 'notifikasi notifications alert pesan pembayaran',
            ],
        ];

        if ($query === '') {
            return $catalog;
        }

        $needle = mb_strtolower($query);

        return array_values(array_filter($catalog, static function (array $item) use ($needle): bool {
            $haystack = mb_strtolower($item['title'] . ' ' . $item['subtitle'] . ' ' . $item['keywords']);

            return str_contains($haystack, $needle);
        }));
    }

    /**
     * Search recent transactions across description, relations, payment method, amount, and custom fields.
     *
     * @return array<int, array<string, string>>
     */
    private function searchTransactions(string $query): array
    {
        return Transaction::query()
            ->with(['category', 'tourismPlace', 'incomeSource'])
            ->search($query)
            ->latest('transaction_date')
            ->limit(5)
            ->get()
            ->map(static function (Transaction $transaction): array {
                $parts = array_filter([
                    $transaction->transaction_date?->format('d M Y'),
                    $transaction->category?->name,
                    $transaction->tourismPlace?->name,
                    $transaction->incomeSource?->name,
                ]);

                $typeLabel = $transaction->type === 'income'
                    ? __('messages.income')
                    : __('messages.expense');

                return [
                    'title' => $transaction->description,
                    'subtitle' => implode(' · ', $parts),
                    'meta' => rupiah($transaction->amount),
                    'badge' => $typeLabel,
                    'badgeTone' => $transaction->type === 'income' ? 'income' : 'expense',
                    'url' => route('transactions.edit', $transaction),
                ];
            })
            ->all();
    }

    /**
     * Search categories, tourism places, and income sources.
     *
     * @return array<int, array<string, string>>
     */
    private function searchMasters(string $query): array
    {
        $items = [];

        $places = TourismPlace::query()
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                    ->orWhere('description', 'like', "%{$query}%");
            })
            ->orderBy('name')
            ->limit(3)
            ->get();

        foreach ($places as $place) {
            $items[] = [
                'title' => $place->name,
                'subtitle' => $place->description ?: __('messages.places'),
                'badge' => __('messages.places'),
                'badgeTone' => 'master',
                'url' => route('transactions.index', ['tourism_place_id' => $place->id]),
                'secondaryLabel' => __('messages.master_data'),
                'secondaryUrl' => route('masters.index'),
            ];
        }

        $categories = Category::query()
            ->where('name', 'like', "%{$query}%")
            ->orderBy('name')
            ->limit(3)
            ->get();

        foreach ($categories as $category) {
            $typeLabel = match ($category->type) {
                'income' => __('messages.income'),
                'expense' => __('messages.expense'),
                default => __('messages.both'),
            };

            $items[] = [
                'title' => $category->name,
                'subtitle' => __('messages.categories') . ' · ' . $typeLabel,
                'badge' => __('messages.categories'),
                'badgeTone' => 'master',
                'url' => route('transactions.index', ['category_id' => $category->id]),
                'secondaryLabel' => __('messages.master_data'),
                'secondaryUrl' => route('masters.index'),
            ];
        }

        $sources = IncomeSource::query()
            ->where('name', 'like', "%{$query}%")
            ->orderBy('name')
            ->limit(3)
            ->get();

        foreach ($sources as $source) {
            $items[] = [
                'title' => $source->name,
                'subtitle' => __('messages.sources'),
                'badge' => __('messages.sources'),
                'badgeTone' => 'master',
                'url' => route('transactions.index', ['income_source_id' => $source->id]),
                'secondaryLabel' => __('messages.master_data'),
                'secondaryUrl' => route('masters.index'),
            ];
        }

        return array_slice($items, 0, 6);
    }

    /**
     * Search authenticated user's notifications.
     *
     * @return array<int, array<string, string>>
     */
    private function searchNotifications(Request $request, string $query): array
    {
        $user = $request->user();
        if (! $user) {
            return [];
        }

        return $user->notifications()
            ->where('data', 'like', "%{$query}%")
            ->latest()
            ->limit(3)
            ->get()
            ->map(static function ($notification): array {
                $status = $notification->data['status'] ?? '';
                $statusLabel = match ($status) {
                    'success' => __('messages.payment_success'),
                    'pending' => __('messages.payment_pending'),
                    default => __('messages.notifications'),
                };

                $message = $notification->data['message']
                    ?? ('Rp ' . number_format((float) ($notification->data['amount'] ?? 0), 0, ',', '.'));

                return [
                    'title' => $message,
                    'subtitle' => $statusLabel . ' · ' . $notification->created_at->diffForHumans(),
                    'badge' => __('messages.notifications'),
                    'badgeTone' => 'notification',
                    'url' => $notification->data['url'] ?? route('notifications.index'),
                ];
            })
            ->all();
    }
}
