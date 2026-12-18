<div class="sa-toolbar sa-toolbar--search-hidden sa-app__toolbar">
    <div class="sa-toolbar__body">
        <div class="sa-toolbar__item">
            <button class="sa-toolbar__button" type="button" aria-label="{{ __('Menu') }}"
                data-sa-toggle-sidebar>
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20"
                    viewbox="0 0 20 20" fill="currentColor">
                    <path d="M1,11V9h18v2H1z M1,3h18v2H1V3z M15,17H1v-2h14V17z"></path>
                </svg>
            </button>
        </div>
        <div class="sa-toolbar__item sa-toolbar__item--search">
            <form class="sa-search sa-search--state--pending">
                <div class="sa-search__body">
                    <label class="visually-hidden" for="input-search">{{ __('Search for:') }}</label>
                    <div class="sa-search__icon">
                        <svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em"
                            viewbox="0 0 16 16" fill="currentColor">
                            <path
                                d="M16.243 14.828C16.243 14.828 16.047 15.308 15.701 15.654C15.34 16.015 14.828 16.242 14.828 16.242L10.321 11.736C9.247 12.522 7.933 13 6.5 13C2.91 13 0 10.09 0 6.5C0 2.91 2.91 0 6.5 0C10.09 0 13 2.91 13 6.5C13 7.933 12.522 9.247 11.736 10.321L16.243 14.828ZM6.5 2C4.015 2 2 4.015 2 6.5C2 8.985 4.015 11 6.5 11C8.985 11 11 8.985 11 6.5C11 4.015 8.985 2 6.5 2Z">
                            </path>
                        </svg>
                    </div>
                    <input type="text" id="input-search" class="sa-search__input" placeholder="{{ __('Search for the truth') }}" autocomplete="off">
                        <button class="sa-search__cancel d-sm-none" type="button" aria-label="{{ __('Close search') }}">
                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewbox="0 0 12 12" fill="currentColor">
                            <path
                                d="M10.8,10.8L10.8,10.8c-0.4,0.4-1,0.4-1.4,0L6,7.4l-3.4,3.4c-0.4,0.4-1,0.4-1.4,0l0,0c-0.4-0.4-0.4-1,0-1.4L4.6,6L1.2,2.6 c-0.4-0.4-0.4-1,0-1.4l0,0c0.4-0.4,1-0.4,1.4,0L6,4.6l3.4-3.4c0.4-0.4,1-0.4,1.4,0l0,0c0.4,0.4,0.4,1,0,1.4L7.4,6l3.4,3.4 C11.2,9.8,11.2,10.4,10.8,10.8z">
                            </path>
                        </svg>
                    </button>
                    <div class="sa-search__field"></div>
                </div>
                <div class="sa-search__dropdown">
                    <div class="sa-search__dropdown-loader"></div>
                    <div class="sa-search__dropdown-wrapper">
                        <div class="sa-search__suggestions sa-suggestions"></div>
                        <div class="sa-search__help sa-search__help--type--no-results">
                            <div class="sa-search__help-title">{{ __('No results for') }}
                                &quot;<span class="sa-search__query"></span>&quot;</div>
                            <div class="sa-search__help-subtitle">{{ __('Make sure that all words are spelled correctly.') }}</div>
                        </div>
                        <div class="sa-search__help sa-search__help--type--greeting">
                            <div class="sa-search__help-title">{{ __('Start typing to search for') }}</div>
                            <div class="sa-search__help-subtitle">{{ __('Products, orders, customers, actions, etc.') }}</div>
                        </div>
                    </div>
                </div>
                <div class="sa-search__backdrop"></div>
            </form>
        </div>
        <div class="mx-auto"></div>
        <div class="sa-toolbar__item d-sm-none">
            <button class="sa-toolbar__button" type="button" aria-label="{{ __('Show search') }}" data-sa-action="show-search">
                <svg xmlns="http://www.w3.org/2000/svg"
                    width="1em" height="1em" viewbox="0 0 16 16" fill="currentColor">
                    <path
                        d="M16.243 14.828C16.243 14.828 16.047 15.308 15.701 15.654C15.34 16.015 14.828 16.242 14.828 16.242L10.321 11.736C9.247 12.522 7.933 13 6.5 13C2.91 13 0 10.09 0 6.5C0 2.91 2.91 0 6.5 0C10.09 0 13 2.91 13 6.5C13 7.933 12.522 9.247 11.736 10.321L16.243 14.828ZM6.5 2C4.015 2 2 4.015 2 6.5C2 8.985 4.015 11 6.5 11C8.985 11 11 8.985 11 6.5C11 4.015 8.985 2 6.5 2Z">
                    </path>
                </svg>
            </button>
        </div>
        <div class="sa-toolbar__item dropdown">
            <button class="sa-toolbar__button" type="button" id="dropdownMenuButton3" data-bs-toggle="dropdown" data-bs-reference="parent" data-bs-offset="0,1" aria-expanded="false">
                <img src="{{ asset('vendor/flag-icons/24/'.config('localization.locales.'.app()->getLocale().'.flag')) }}" class="sa-language-icon" alt="{{ config('localization.locales.'.app()->getLocale().'.name') }}">
            </button>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="dropdownMenuButton3">
                @php
                    $localizedPath = request()->segments();
                    array_shift($localizedPath);
                    $localizedPath = implode('/', $localizedPath);
                    $queryString = request()->getQueryString();
                @endphp
                @foreach (config('localization.locales') as $locale => $language)
                    <li>
                        <a
                            href="{{ url($locale.($localizedPath !== '' ? '/'.$localizedPath : '').($queryString ? '?'.$queryString : '')) }}"
                            class="dropdown-item d-flex align-items-center {{ app()->getLocale() === $locale ? 'active' : '' }}"
                            @if (app()->getLocale() === $locale) aria-current="true" @endif
                        >
                                <img src="{{ asset('vendor/flag-icons/24/'.$language['flag']) }}" class="sa-language-icon mx-3" alt="">
                                <span class="ps-2">{{ __($language['name']) }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
        <div class="sa-toolbar__item dropdown">
            @php
                $headerNotifications = Auth::user()?->unreadNotifications()->latest()->limit(10)->get() ?? collect();
                $unreadHeaderNotifications = Auth::user()?->unreadNotifications()->count() ?? 0;
            @endphp
            <button class="sa-toolbar__button" type="button" id="dropdownMenuButton2" data-bs-toggle="dropdown"
                data-bs-reference="parent" data-bs-offset="0,1" aria-expanded="false">
                <svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em"
                    viewbox="0 0 16 16" fill="currentColor">
                    <path
                        d="M8,13c0,0-5.2,0-7,0c0-1-0.1-1.9,1-1.9C2,5,4,2,6,2c0-1.1,0-2,2-2c1.9,0,2,0.9,2,2c2,0,4,3,4,9c1,0,1,1,1,2C12.7,13,8,13,8,13z M6,14h4c0,1.1,0,2-2,2C6,16,6,15.1,6,14L6,14L6,14z">
                    </path>
                </svg>
                @if ($unreadHeaderNotifications > 0)
                    <span class="sa-toolbar__button-indicator">{{ $unreadHeaderNotifications }}</span>
                @endif
            </button>
            <div class="dropdown-menu dropdown-menu-end py-0" aria-labelledby="dropdownMenuButton2">
                <div class="sa-notifications">
                    <div class="sa-notifications__header">
                        <div class="sa-notifications__header-title">{{ __('Notifications') }}</div>
                        <button
                            id="markNotificationsRead"
                            class="sa-notifications__header-action border-0 bg-transparent"
                            type="button"
                            data-url="{{ route('notifications.read', ['locale' => app()->getLocale()]) }}"
                        >{{ __('Mark All as Read') }}</button>
                    </div>
                    <ul class="sa-notifications__list" id="headerNotificationsList">
                        @forelse ($headerNotifications as $notification)
                            @php
                                $alert = $notification->data;

                                if (($alert['type'] ?? null) === 'low_stock' && !empty($alert['product_id'])) {
                                    $notifiedProduct = \App\Models\Product::find($alert['product_id']);

                                    if ($notifiedProduct) {
                                        $alert['message'] = $notifiedProduct->name.' — '.$notifiedProduct->stock_quantity.' / '.$notifiedProduct->min_stock;
                                    }
                                }
                            @endphp
                            <li class="sa-notifications__item">
                                <a
                                    href="{{ $alert['url'] ?? '#' }}"
                                    class="sa-notifications__item-button"
                                    data-read-url="{{ route('notifications.single.read', ['locale' => app()->getLocale(), 'notification' => $notification->id]) }}"
                                >
                                    <div class="sa-notifications__item-body">
                                        <div class="sa-notifications__item-title sa-notifications__item-title--nowrap">
                                            {{ __($alert['title'] ?? 'Notification') }}
                                        </div>
                                        <div class="sa-notifications__item-subtitle sa-notifications__item-subtitle--nowrap">
                                            {{ $alert['message'] ?? '' }} — {{ $notification->updated_at->diffForHumans() }}
                                        </div>
                                    </div>
                                </a>
                            </li>
                        @empty
                            <li class="sa-notifications__item">
                                <div class="sa-notifications__item-body">
                                    <div class="sa-notifications__item-title">{{ __('dashboard.no_notifications') }}</div>
                                </div>
                            </li>
                        @endforelse
                    </ul>
                    <div class="sa-notifications__footer">
                        <a class="sa-notifications__footer-action" href="{{ route('inventory-alerts.index') }}">{{ __('See all notifications') }}</a>
                    </div>
                </div>
            </div>
        </div>
        <div class="dropdown sa-toolbar__item">
            <button class="sa-toolbar-user" type="button" id="dropdownMenuButton" data-bs-toggle="dropdown"
                data-bs-offset="0,1" aria-expanded="false">
                <span class="sa-toolbar-user__avatar sa-symbol sa-symbol--shape--rounded">
                    <img src="{{ asset('images/customers/user-4-64x64.png') }}" width="64" height="64" alt>
                </span>
                    <span class="sa-toolbar-user__info">
                    <span class="sa-toolbar-user__title">{{ Auth::user()->name }}</span>
                    <span class="sa-toolbar-user__subtitle">{{ Auth::user()->email }}</span>
                </span>
            </button>
            <ul class="dropdown-menu w-100" aria-labelledby="dropdownMenuButton">
                <li><a class="dropdown-item" href="{{ route('profile.edit') }}">{{ __('Edit Profile') }}</a></li>
                <li><a class="dropdown-item" href="{{ route('password.edit') }}">{{ __('Edit Password') }}</a></li>
                <li><a class="dropdown-item" href="#">{{ __('Settings') }}</a></li>
                <li>
                    <hr class="dropdown-divider">
                </li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf

                        <button
                            type="submit"
                            class="dropdown-item"
                        >
                            {{ __('Sign Out') }}
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
    <div class="sa-toolbar__shadow"></div>
</div><!-- sa-app__toolbar / end -->

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const markReadButton = document.getElementById('markNotificationsRead');
        const notificationsList = document.getElementById('headerNotificationsList');

        if (!markReadButton || !notificationsList) {
            return;
        }

        markReadButton.addEventListener('click', async function () {
            markReadButton.disabled = true;

            try {
                const response = await fetch(markReadButton.dataset.url, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': @json(csrf_token()),
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });

                if (!response.ok) {
                    throw new Error('Notifications could not be marked as read.');
                }

                notificationsList.innerHTML = `
                    <li class="sa-notifications__item">
                        <div class="sa-notifications__item-body">
                            <div class="sa-notifications__item-title">{{ __('dashboard.no_notifications') }}</div>
                        </div>
                    </li>
                `;

                document
                    .querySelectorAll('.sa-toolbar__button-indicator')
                    .forEach(function (indicator) {
                        indicator.remove();
                    });
            } catch (error) {
                markReadButton.disabled = false;
            }
        });

        notificationsList.querySelectorAll('[data-read-url]').forEach(function (notificationLink) {
            notificationLink.addEventListener('click', async function (event) {
                event.preventDefault();

                const destination = notificationLink.href;
                const item = notificationLink.closest('.sa-notifications__item');

                try {
                    const response = await fetch(notificationLink.dataset.readUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': @json(csrf_token()),
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });

                    if (!response.ok) {
                        throw new Error('Notification could not be marked as read.');
                    }

                    if (item) {
                        item.remove();
                    }

                    document.querySelectorAll('.sa-toolbar__button-indicator').forEach(function (indicator) {
                        const count = parseInt(indicator.textContent, 10);

                        if (count > 1) {
                            indicator.textContent = count - 1;
                        } else {
                            indicator.remove();
                        }
                    });
                } catch (error) {
                    window.location.assign(destination);
                    return;
                }

                window.location.assign(destination);
            });
        });
    });
</script>
