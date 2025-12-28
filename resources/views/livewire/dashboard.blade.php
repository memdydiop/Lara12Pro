<?php

use Livewire\Volt\Component;
use Livewire\Attributes\Layout;
use App\Domain\Users\Models\User;
use App\Domain\Users\Models\Invitation;
use Spatie\Activitylog\Models\Activity;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

new #[Layout('components.layouts.app')] class extends Component {
    
    public function with(): array
    {
        // 1. Calcul des Stats Globales (KPI)
        $stats = [
            'total_users'       => User::count(),
            'active_users'      => User::active()->count(),
            'pending_invites'   => Invitation::valid()->count(),
            'users_last_30_days'=> User::recent(30)->count(),
        ];

        // 2. Calcul du Graphique (6 derniers mois)
        // On prépare les labels et les données
        $months = collect(range(5, 0))->map(function($i) {
            return now()->subMonths($i)->startOfMonth();
        });

        // Requête optimisée pour PostgreSQL
        $registrations = User::select(
                DB::raw('count(id) as count'), 
                // UTILISER TO_CHAR pour Postgres
                DB::raw("TO_CHAR(created_at, 'YYYY-MM') as month_year")
            )
            ->where('created_at', '>=', now()->subMonths(6)->startOfMonth())
            // En Postgres, il est parfois préférable de grouper par l'expression brute plutôt que l'alias
            ->groupBy(DB::raw("TO_CHAR(created_at, 'YYYY-MM')")) 
            ->pluck('count', 'month_year');

        // On fusionne pour garantir qu'il n'y a pas de trous (mois à 0)
        $chartData = [
            'labels' => $months->map(fn($m) => $m->translatedFormat('M Y'))->toArray(),
            'data'   => $months->map(fn($m) => $registrations[$m->format('Y-m')] ?? 0)->toArray(),
        ];

        return [
            'stats'             => $stats,
            'chart'             => $chartData,
            'recent_activities' => Activity::with('causer')->latest()->take(5)->get(),
        ];
    }
};
?>

<x-layouts.app.page heading="Tableau de bord" subheading="Vue d'ensemble de votre application">

    <x-slot:assets>
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    </x-slot:assets>

    <x-slot:breadcrumbs>
        <flux:breadcrumbs.item href="#" icon="home" />
        <flux:breadcrumbs.item href="#">Blog</flux:breadcrumbs.item>
        <flux:breadcrumbs.item>Post</flux:breadcrumbs.item>
    </x-slot:breadcrumbs>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 lg:col-span-2">
            
            <div class="bg-white p-6 rounded-xl shadow-sm  flex flex-col justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Utilisateurs Totaux</p>
                    <p class="text-3xl font-bold text-gray-900 mt-2">{{ $stats['total_users'] }}</p>
                </div>
                <div class="mt-4 flex items-center text-sm">
                    <span class="text-green-600 font-medium bg-green-50 px-2 py-1 rounded">
                        +{{ $stats['users_last_30_days'] }} nouveaux
                    </span>
                    <span class="text-gray-400 ml-2">30 jours</span>
                </div>
            </div>

            <div class="bg-white p-6 rounded-xl shadow-sm  flex flex-col justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Invitations en cours</p>
                    <p class="text-3xl font-bold text-gray-900 mt-2">{{ $stats['pending_invites'] }}</p>
                </div>
                <div class="mt-4 text-sm text-gray-400">En attente de validation</div>
            </div>

             <div class="bg-white p-6 rounded-xl shadow-sm flex flex-col justify-between">
                <div>
                    <p class="text-sm font-medium text-gray-500">Comptes Actifs</p>
                    <p class="text-3xl font-bold text-gray-900 mt-2">{{ $stats['active_users'] }}</p>
                </div>
            </div>

            <div class="bg-white p-6 rounded-xl shadow-sm  flex items-center justify-center text-gray-400">
                <span class="text-sm">Autre indicateur...</span>
            </div>
        </div>

        <div class="bg-white p-6 rounded-xl shadow-sm  lg:col-span-1">
            <h3 class="text-sm font-medium text-gray-500 mb-4">Inscriptions (6 mois)</h3>
            
            <div class="relative h-64 w-full"
                x-data="{
                    init() {
                        new Chart(this.$refs.canvas, {
                            type: 'bar',
                            data: {
                                labels: @json($chart['labels']),
                                datasets: [{
                                    label: 'Nouveaux utilisateurs',
                                    data: @json($chart['data']),
                                    backgroundColor: '#4F46E5', // Indigo-600
                                    borderRadius: 4,
                                    barThickness: 20
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: { legend: { display: false } },
                                scales: {
                                    y: { beginAtZero: true, grid: { display: false } },
                                    x: { grid: { display: false } }
                                }
                            }
                        });
                    }
                }"
            >
                <canvas x-ref="canvas"></canvas>
            </div>
        </div>
    </div>

    <div class="">
        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
            <div class="px-4 py-3 border-b">
                <flux:heading level="3" size="lg">Activités Récentes</flux:heading>
            </div>
            <div class="divide-y divide-gray-50">
                @forelse($recent_activities as $activity)
                    <div class="p-4 flex items-start gap-4 hover:bg-gray-50 transition">
                        <div class="flex-shrink-0">
                             <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center text-xs font-bold">
                                {{ substr($activity->causer->name ?? 'S', 0, 1) }}
                             </div>
                        </div>
                        <div class="flex-1">
                            <p class="text-sm text-gray-800">
                                <span class="font-semibold">{{ $activity->causer->name ?? 'Système' }}</span>
                                <span class="text-gray-600">{{ $activity->description }}</span>
                            </p>
                            <p class="text-xs text-gray-400 mt-1">
                                {{ $activity->created_at->diffForHumans() }}
                            </p>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-gray-500">Aucune activité récente.</div>
                @endforelse
            </div>
        </div>
    </div>

</x-layouts.app.page>