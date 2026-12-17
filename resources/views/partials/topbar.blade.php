<header class="topbar">

    {{-- Mobile menu --}}
    <button
        class="topbar-menu-button"
        type="button"
        aria-label="Buka navigasi"
        data-sidebar-toggle
    >
        ☰
    </button>

    {{-- Page title --}}
    <div class="topbar-title">
        {{ $title
            ?? match (true) {
                request()->routeIs('reports.*') => __('messages.financial_reports'),
                request()->routeIs('transactions.create') => __('messages.add_entry'),
                request()->routeIs('transactions.edit') => __('messages.edit_financial_entry'),
                request()->routeIs('transactions.*') => __('messages.financial_data'),
                request()->routeIs('masters.*'), request()->routeIs('categories.*') => __('messages.master_data'),
                request()->routeIs('notifications.*') => __('messages.notifications'),
                default => __('messages.dashboard'),
            }
        }}
    </div>

    {{-- Global Search --}}
    <div
        class="global-search-wrapper"
        data-global-search
        data-search-url="{{ route('global.search') }}"
        data-empty-label="{{ __('messages.search_empty') }}"
        data-loading-label="{{ __('messages.search_loading') }}"
        data-error-label="{{ __('messages.search_error') }}"
    >
        <form
            class="global-search"
            action="{{ route('transactions.index') }}"
            method="GET"
            role="search"
        >
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="10.8" cy="10.8" r="6.8"></circle>
                <path d="m16 16 5 5"></path>
            </svg>

            <input
                type="search"
                name="search"
                value="{{ request('search') }}"
                placeholder="{{ __('messages.search_placeholder') }}"
                aria-label="{{ __('messages.search_placeholder') }}"
                autocomplete="off"
                data-global-search-input
            >

            <button
                type="button"
                class="search-clear-btn"
                aria-label="Clear search"
                data-global-search-clear
                hidden
            >&times;</button>
        </form>

        <div
            class="global-search-dropdown"
            role="listbox"
            data-global-search-results
            hidden
        ></div>
    </div>
    {{-- Topbar Actions --}}
    <div class="topbar-actions">

        {{-- Notifications --}}
        <div class="topbar-dropdown">
            <details class="dropdown-details">

                <summary
                    class="icon-button notification-button"
                    title="Notifikasi"
                    aria-label="Notifikasi"
                >
                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        width="19"
                        height="19"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2.1"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"></path>
                        <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"></path>
                    </svg>
                    @if(auth()->check() && auth()->user()->unreadNotifications->count() > 0)
                        <i></i>
                    @endif
                </summary>

                <div class="dropdown-menu">

                    <div class="dropdown-header">
                        {{ __('messages.notifications') }}
                    </div>

                    @forelse(auth()->user()->notifications->take(5) as $notification)
                        @php
                            $isSuccess =
                                ($notification->data['status'] ?? '') === 'success';
                            $isPending =
                                ($notification->data['status'] ?? '') === 'pending';
                            $notificationColor = $isSuccess ? '#166534' : ($isPending ? '#854d0e' : '#991b1b');
                        @endphp

                        <a
                            href="{{ $notification->data['url'] ?? '#' }}"
                            class="dropdown-item"
                            style="
                                display:flex;
                                gap:10px;
                                align-items:flex-start;
                                padding:10px 12px;
                                background:{{ $isSuccess ? '#f0fdf4' : ($isPending ? '#fffbeb' : '#fef2f2') }};
                                border-bottom:1px solid var(--line);
                            "
                        >
                            <div style="font-size:18px;line-height:1;">
                                {{ $isSuccess ? '✅' : ($isPending ? '⏳' : '❌') }}
                            </div>


                            <div
                                style="
                                    display:flex;
                                    flex-direction:column;
                                    gap:2px;
                                "
                            >
                                <span style="font-weight: 700; font-size: 13px; color: {{ $notificationColor }};">
                                    {{ $isSuccess ? __('messages.payment_success') : ($isPending ? __('messages.payment_pending') : __('messages.payment_failed')) }}
                                </span>

                                <span
                                    style="
                                        font-size:12px;
                                        color:#4b5563;
                                    "
                                >
                                    {{
                                        $notification->data['message']
                                        ?? 'Transaksi sebesar Rp '
                                        . number_format(
                                            $notification->data['amount'] ?? 0,
                                            0,
                                            ',',
                                            '.'
                                        )
                                    }}
                                </span>

                                <span
                                    style="
                                        font-size:10px;
                                        color:#9ca3af;
                                        margin-top:2px;
                                    "
                                >
                                    {{ $notification->created_at->diffForHumans() }}
                                </span>
                            </div>
                        </a>
                    @empty

                        <div
                            class="dropdown-item"
                            style="
                                text-align:center;
                                color:#9ca3af;
                                padding:12px;
                            "
                        >
                            {{ __('messages.no_notifications') }}
                        </div>
                    @endforelse

                    <div class="dropdown-divider"></div>
                    <a
                        href="{{ route('notifications.index') }}"
                        class="dropdown-item"
                        style="
                            text-align:center;
                            justify-content:center;
                            font-weight:600;
                        "
                    >
                        {{ __('messages.view_all_notifications') }}
                    </a>
                </div>
            </details>
        </div>

        {{-- Language Switcher (Direct Toggle EN / ID) --}}
        @php
            $currentLocale = app()->getLocale();
            $nextLocale = $currentLocale === 'id' ? 'en' : 'id';
        @endphp

        <a 
            href="{{ route('lang.switch', $nextLocale) }}" 
            class="icon-button"
            title="Switch to {{ strtoupper($nextLocale) }}"
            style="
            display: inline-flex; 
            align-items: center; 
            justify-content: center; 
            width: 38px; 
            height: 38px; 
            border-radius: 50%; 
            border: 2px solid currentColor; 
            font-weight: 800; 
            font-size: 13px; 
            text-decoration: none;
            letter-spacing: 0.5px;
            transition: transform 0.2s ease, background-color 0.2s ease;
        "
        >
            {{ strtoupper($currentLocale) }}
        </a>


        {{-- Profile --}}
        <div class="topbar-dropdown">
            <details class="dropdown-details">

                <summary
                    class="profile-avatar"
                    title="Keluar / Logout"
                    aria-label="Keluar / Logout"
                >
                    <svg
                        width="20"
                        height="20"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2.2"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                        <polyline points="16 17 21 12 16 7"></polyline>
                        <line x1="21" y1="12" x2="9" y2="12"></line>
                    </svg>
                </summary>

                <div class="dropdown-menu">

                    <div class="dropdown-header">
                        {{ auth()->user()->name ?? 'Odeon Manager' }}
                    </div>

                    <div class="dropdown-subtext">
                        {{ auth()->user()->email ?? 'admin@odeon.id' }}
                    </div>

                    <div class="dropdown-divider"></div>

                    <form
                        method="POST"
                        action="{{ route('logout') }}"
                    >
                        @csrf
                        <button
                            type="submit"
                            class="dropdown-item dropdown-danger"
                        >
                            <svg
                                width="18"
                                height="18"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                aria-hidden="true"
                            >
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                                <polyline points="16 17 21 12 16 7"></polyline>
                                <line x1="21" y1="12" x2="9" y2="12"></line>
                            </svg>
                            <span>Keluar / Logout</span>
                        </button>
                    </form>
                </div>
            </details>
        </div>
    </div>
</header>