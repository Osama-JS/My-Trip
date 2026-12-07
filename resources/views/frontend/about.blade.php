@extends('frontend.layouts.app')

@section('title', __('About Us'))
@section('meta_description', __('Learn more about our tourism platform and our mission to provide unforgettable travel experiences.'))

@section('content')
    @php
        $locale = app()->getLocale();
        $appName = config('app.name');
        $siteName = \App\Models\Setting::get('site_name_' . $locale, $appName);
        $contactPhone = \App\Models\Setting::get('contact_phone');
        $contactEmail = \App\Models\Setting::get('contact_email');

        $resolveSetting = function ($key, $default) use ($appName) {
            $val = \App\Models\Setting::get($key);
            return (!empty($val) && $val !== $appName) ? $val : $default;
        };

        $mission_title = $resolveSetting(
            'mission_title_' . $locale,
            $locale == 'ar'
                ? 'نصنع تجارب سفر استثنائية تجمع بين الفخامة والسهولة والأمان'
                : 'Crafting Extraordinary Travel Experiences with Ease, Luxury & Trust'
        );

        $mission_desc = $resolveSetting(
            'mission_desc_' . $locale,
            $locale == 'ar'
                ? "في {$siteName} نؤمن أن كل رحلة هي ذكرى تُروى. نوفر لك منظومة متكاملة لحجز تذاكر الطيران العالمية وأفخم الفنادق والباقات السياحية المصممة بعناية، مدعومة بتقنيات ذكاء اصطناعي حديثة وفريق خدمة عملاء يعمل على مدار الساعة لراحتك."
                : "At {$siteName}, we believe every journey is a story worth remembering. We deliver an all-in-one booking ecosystem for global flights, luxury hotels, and handcrafted tour packages — powered by smart AI technology and 24/7 traveler care."
        );

        $values = [
            [
                'num'   => '01',
                'title' => $resolveSetting('value_1_title_' . $locale, __('Global Coverage')),
                'desc'  => $resolveSetting('value_1_desc_' . $locale, __('Access hundreds of destinations, airlines, and top-rated hotels worldwide through one unified network.')),
                'icon'  => $resolveSetting('value_1_icon', 'fas fa-globe-americas'),
            ],
            [
                'num'   => '02',
                'title' => $resolveSetting('value_2_title_' . $locale, __('Trust & Transparency')),
                'desc'  => $resolveSetting('value_2_desc_' . $locale, __('Transparent pricing with exclusive seasonal deals and zero hidden charges at checkout.')),
                'icon'  => $resolveSetting('value_2_icon', 'fas fa-shield-alt'),
            ],
            [
                'num'   => '03',
                'title' => $resolveSetting('value_3_title_' . $locale, __('Curated Excellence')),
                'desc'  => $resolveSetting('value_3_desc_' . $locale, __('Every itinerary, hotel, and partner is carefully vetted to ensure the highest standards of hospitality.')),
                'icon'  => $resolveSetting('value_3_icon', 'fas fa-gem'),
            ],
            [
                'num'   => '04',
                'title' => $resolveSetting('value_4_title_' . $locale, __('24/7 Dedicated Support')),
                'desc'  => $resolveSetting('value_4_desc_' . $locale, __('Our experienced travel specialists are available around the clock to assist you before, during, and after your trip.')),
                'icon'  => $resolveSetting('value_4_icon', 'fas fa-headset'),
            ],
        ];
    @endphp

    {{-- ═══ 1. CINEMATIC ABOUT HERO ═══ --}}
    <section class="fe-about-hero fe-about-hero-pro">
        <div class="fe-about-hero-bg"></div>
        <div class="fe-hero-grid-pattern"></div>
        <div class="fe-container" style="position:relative;z-index:2;">
            <div class="fe-hero-breadcrumb" style="margin-bottom:var(--space-5);">
                <a href="{{ route('home') }}">{{ __('Home') }}</a>
                <i class="fas fa-chevron-right fe-rtl-flip"></i>
                <span>{{ __('About Us') }}</span>
            </div>

            <div class="fe-hero-badge" style="margin-bottom:var(--space-5);">
                <span class="fe-badge-pulse"></span>
                <span>{{ __('Certified Travel & Tourism Platform') }}</span>
            </div>

            <h1>{{ __('About Us') }} — <span>{{ $siteName }}</span></h1>
            <p>{{ __('We are dedicated to providing exceptional travel experiences. Discover our story and what drives us to be the best.') }}</p>
        </div>
    </section>

    {{-- ═══ 2. FLOATING ANIMATED STATS CARDS ═══ --}}
    <div class="fe-container">
        <div class="fe-about-stats fe-about-stats-pro">
            <div class="fe-about-stat fe-about-stat-pro fe-animate">
                <div class="fe-about-stat-icon"><i class="fas fa-plane-departure"></i></div>
                <div class="fe-about-stat-value"><span class="fe-about-counter" data-target="{{ (int)($stats['trips'] ?? 0) }}">{{ $stats['trips'] ?? 0 }}</span>+</div>
                <div class="fe-about-stat-label">{{ __('Verified Trips') }}</div>
            </div>
            <div class="fe-about-stat fe-about-stat-pro fe-animate">
                <div class="fe-about-stat-icon"><i class="fas fa-globe-americas"></i></div>
                <div class="fe-about-stat-value"><span class="fe-about-counter" data-target="{{ (int)($stats['destinations'] ?? 0) }}">{{ $stats['destinations'] ?? 0 }}</span>+</div>
                <div class="fe-about-stat-label">{{ __('Destinations') }}</div>
            </div>
            <div class="fe-about-stat fe-about-stat-pro fe-animate">
                <div class="fe-about-stat-icon"><i class="fas fa-users"></i></div>
                <div class="fe-about-stat-value"><span class="fe-about-counter" data-target="{{ (int)($stats['customers'] ?? 0) }}">{{ $stats['customers'] ?? 0 }}</span>+</div>
                <div class="fe-about-stat-label">{{ __('Happy Travelers') }}</div>
            </div>
            <div class="fe-about-stat fe-about-stat-pro fe-animate">
                <div class="fe-about-stat-icon"><i class="fas fa-star"></i></div>
                <div class="fe-about-stat-value">{{ $stats['rating'] ?? '4.8' }} / 5</div>
                <div class="fe-about-stat-label">{{ __('Traveler Rating') }}</div>
            </div>
        </div>
    </div>

    {{-- ═══ 3. 2-COLUMN EDITORIAL STORY, MISSION & VISION ═══ --}}
    <section class="fe-section" style="padding-top:var(--space-10);">
        <div class="fe-container">
            <div class="fe-about-story-grid">
                {{-- Visual Collage Column --}}
                <div class="fe-about-story-media fe-animate">
                    <div class="fe-about-img-main">
                        <img src="https://images.unsplash.com/photo-1469854523086-cc02fe5d8800?q=80&w=1400&auto=format&fit=crop"
                             alt="{{ $siteName }}" loading="lazy">
                    </div>
                    <div class="fe-about-img-sub">
                        <img src="https://images.unsplash.com/photo-1507525428034-b723cf961d3e?q=80&w=800&auto=format&fit=crop"
                             alt="{{ __('Luxury Getaways') }}" loading="lazy">
                    </div>
                    <div class="fe-about-exp-badge">
                        <div class="fe-about-exp-icon"><i class="fas fa-award"></i></div>
                        <div>
                            <strong>{{ __('Smart & Trusted Travel Partner') }}</strong>
                            <span>{{ __('Excellence in Every Mile') }}</span>
                        </div>
                    </div>
                </div>

                {{-- Content Column --}}
                <div class="fe-about-story-content fe-animate">
                    <span class="fe-section-subtitle">{{ __('Our Story & Mission') }}</span>
                    <h2 class="fe-section-title">{{ $mission_title }}</h2>
                    <p class="fe-about-story-lead">{{ $mission_desc }}</p>

                    {{-- Mission & Vision Cards --}}
                    <div class="fe-mv-grid">
                        <div class="fe-mv-card">
                            <div class="fe-mv-icon"><i class="fas fa-bullseye"></i></div>
                            <h4>{{ __('Our Mission') }}</h4>
                            <p>{{ __('Delivering seamless, reliable, and inspiring travel bookings powered by smart technology and transparent pricing.') }}</p>
                        </div>
                        <div class="fe-mv-card">
                            <div class="fe-mv-icon fe-mv-icon-gold"><i class="fas fa-eye"></i></div>
                            <h4>{{ __('Our Vision') }}</h4>
                            <p>{{ __('To be the region’s most trusted digital gateway for global flights, luxury hotels, and curated holiday experiences.') }}</p>
                        </div>
                    </div>

                    {{-- Key Differentiators --}}
                    <div class="fe-about-check-grid">
                        <div class="fe-about-check-item">
                            <i class="fas fa-check-circle"></i>
                            <span>{{ __('100% Secure Payment') }}</span>
                        </div>
                        <div class="fe-about-check-item">
                            <i class="fas fa-check-circle"></i>
                            <span>{{ __('Smart AI Passport Scan') }}</span>
                        </div>
                        <div class="fe-about-check-item">
                            <i class="fas fa-check-circle"></i>
                            <span>{{ __('Instant Booking Confirmation') }}</span>
                        </div>
                        <div class="fe-about-check-item">
                            <i class="fas fa-check-circle"></i>
                            <span>{{ __('24/7 Customer Support') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ═══ 4. OUR CORE VALUES (NUMBERED LUXURY CARDS) ═══ --}}
    <section class="fe-section fe-section-dark-luxury">
        <div class="fe-container">
            <div class="fe-section-header">
                <span class="fe-section-subtitle">{{ __('Our Values') }}</span>
                <h2 class="fe-section-title">{{ __('What Sets Us Apart') }}</h2>
                <p class="fe-section-desc">{{ __('The core principles that guide every booking, partnership, and traveler interaction.') }}</p>
            </div>

            <div class="fe-about-values-grid">
                @foreach($values as $val)
                <div class="fe-feature-card-luxury fe-about-value-card fe-animate">
                    <span class="fe-about-value-num">{{ $val['num'] }}</span>
                    <div class="fe-feature-icon"><i class="{{ $val['icon'] }}"></i></div>
                    <h4 class="fe-feature-title">{{ $val['title'] }}</h4>
                    <p class="fe-feature-desc">{{ $val['desc'] }}</p>
                </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ═══ 5. OUR INTEGRATED ECOSYSTEM ═══ --}}
    <section class="fe-section">
        <div class="fe-container">
            <div class="fe-section-header fe-section-header-sm">
                <span class="fe-section-subtitle">{{ __('Our Services') }}</span>
                <h2 class="fe-section-title">{{ __('Everything You Need for a Perfect Journey') }}</h2>
                <p class="fe-section-desc">{{ __('Book flights, luxury hotels, and curated tour packages from one seamless platform.') }}</p>
            </div>

            <div class="fe-services-grid fe-services-grid-pro">
                <a href="{{ route('flights') }}" class="fe-service-card-pro fe-animate">
                    <div class="fe-service-cover">
                        <img src="https://images.unsplash.com/photo-1436491865332-7a61a109cc05?q=80&w=1000&auto=format&fit=crop" alt="{{ __('Global Flight Booking') }}" loading="lazy">
                        <div class="fe-service-cover-overlay"></div>
                        <span class="fe-service-highlight">+500 {{ __('Airlines') }}</span>
                    </div>
                    <div class="fe-service-icon-badge fe-service-icon-blue">
                        <i class="fas fa-plane-departure"></i>
                    </div>
                    <div class="fe-service-body-pro">
                        <h3>{{ __('Global Flight Booking') }}</h3>
                        <p>{{ __('Compare hundreds of airlines worldwide and reserve your seat with instant e-ticketing.') }}</p>
                        <div class="fe-service-footer-cta">
                            <span>{{ __('Search Flights') }}</span>
                            <i class="fas fa-arrow-right fe-rtl-flip"></i>
                        </div>
                    </div>
                </a>

                <a href="{{ route('hotels') }}" class="fe-service-card-pro fe-animate">
                    <div class="fe-service-cover">
                        <img src="https://images.unsplash.com/photo-1566073771259-6a8506099945?q=80&w=1000&auto=format&fit=crop" alt="{{ __('Hotels & Luxury Resorts') }}" loading="lazy">
                        <div class="fe-service-cover-overlay"></div>
                        <span class="fe-service-highlight">+1M {{ __('Properties') }}</span>
                    </div>
                    <div class="fe-service-icon-badge fe-service-icon-gold">
                        <i class="fas fa-hotel"></i>
                    </div>
                    <div class="fe-service-body-pro">
                        <h3>{{ __('Hotels & Luxury Resorts') }}</h3>
                        <p>{{ __('Discover top-rated hotels and resorts at competitive rates with instant room confirmation.') }}</p>
                        <div class="fe-service-footer-cta">
                            <span>{{ __('Search Hotels') }}</span>
                            <i class="fas fa-arrow-right fe-rtl-flip"></i>
                        </div>
                    </div>
                </a>

                <a href="{{ route('trips.index') }}" class="fe-service-card-pro fe-animate">
                    <div class="fe-service-cover">
                        <img src="https://images.unsplash.com/photo-1501785888041-af3ef285b470?q=80&w=1000&auto=format&fit=crop" alt="{{ __('Curated Tour Packages') }}" loading="lazy">
                        <div class="fe-service-cover-overlay"></div>
                        <span class="fe-service-highlight">{{ __('All-Inclusive') }}</span>
                    </div>
                    <div class="fe-service-icon-badge fe-service-icon-emerald">
                        <i class="fas fa-suitcase-rolling"></i>
                    </div>
                    <div class="fe-service-body-pro">
                        <h3>{{ __('Curated Tour Packages') }}</h3>
                        <p>{{ __('Handcrafted travel itineraries combining stays, tours, and transfers for total peace of mind.') }}</p>
                        <div class="fe-service-footer-cta">
                            <span>{{ __('Browse Packages') }}</span>
                            <i class="fas fa-arrow-right fe-rtl-flip"></i>
                        </div>
                    </div>
                </a>
            </div>
        </div>
    </section>

    {{-- ═══ 6. 2-COLUMN FAQ ACCORDION & DIRECT CONTACT HUB ═══ --}}
    <section class="fe-section fe-section-alt">
        <div class="fe-container">
            <div class="fe-faq-split-grid">
                {{-- Direct Contact & Headquarters Card --}}
                <div class="fe-concierge-card fe-animate">
                    <span class="fe-concierge-badge">
                        <span class="fe-badge-pulse"></span>
                        {{ __('24/7 Live Assistance') }}
                    </span>
                    <h2>{{ __('Need Help Planning Your Trip?') }}</h2>
                    <p>{{ __('Have a question about our company, partnerships, or upcoming reservations? Reach our team anytime through the channels below.') }}</p>

                    <div class="fe-concierge-contacts">
                        <a href="{{ $contactPhone ? 'tel:' . $contactPhone : '#' }}" class="fe-concierge-link">
                            <span class="fe-concierge-icon"><i class="fas fa-phone-alt"></i></span>
                            <div>
                                <small>{{ __('Call Us Directly') }}</small>
                                <strong dir="ltr">{{ $contactPhone ?: '+966 50 000 0000' }}</strong>
                            </div>
                        </a>

                        <a href="{{ $contactEmail ? 'mailto:' . $contactEmail : '#' }}" class="fe-concierge-link">
                            <span class="fe-concierge-icon"><i class="fas fa-envelope"></i></span>
                            <div>
                                <small>{{ __('Email Support') }}</small>
                                <strong>{{ $contactEmail ?: 'support@' . request()->getHost() }}</strong>
                            </div>
                        </a>

                        <div class="fe-concierge-link">
                            <span class="fe-concierge-icon"><i class="fas fa-map-marker-alt"></i></span>
                            <div>
                                <small>{{ __('Headquarters') }}</small>
                                <strong>{{ __('Saudi Arabia') }} — {{ __('24/7 Service') }}</strong>
                            </div>
                        </div>
                    </div>

                    <a href="{{ route('trips.index') }}" class="fe-btn fe-btn-accent fe-btn-lg" style="width:100%; justify-content:center;">
                        <span>{{ __('Explore Trips') }}</span>
                        <i class="fas fa-arrow-right fe-rtl-flip"></i>
                    </a>
                </div>

                {{-- Interactive FAQ Accordion --}}
                <div class="fe-faq-right">
                    <div class="fe-faq-right-head">
                        <span class="fe-section-subtitle">{{ __('FAQ') }}</span>
                        <h2 class="fe-section-title" style="margin-bottom:var(--space-2)">{{ __('Frequently Asked Questions') }}</h2>
                    </div>

                    @php
                        $defaultAboutFaqs = [
                            [
                                'q' => $locale == 'ar' ? "ما الذي يميز منصة {$siteName} عن غيرها؟" : "What makes {$siteName} stand out from other travel platforms?",
                                'a' => $locale == 'ar'
                                    ? 'نجمع بين حجز الطيران العالمي والفنادق والباقات السياحية في منصة واحدة بتقنية مسح الجواز بالذكاء الاصطناعي وأسعار شفافة ودعم فني متواصل.'
                                    : 'We unify global flights, hotels, and curated tour packages in one platform featuring AI passport scanning, transparent pricing, and 24/7 customer support.',
                            ],
                            [
                                'q' => $locale == 'ar' ? 'هل الأسعار المعروضة نهائية وتشمل الضرائب؟' : 'Are the displayed prices final and inclusive of taxes?',
                                'a' => $locale == 'ar'
                                    ? 'نعم، نلتزم بالشفافية الكاملة في عرض الأسعار بحيث تظهر كافة الرسوم والضرائب بوضوح قبل إتمام الدفع دون أي رسوم خفية.'
                                    : 'Yes, we uphold full pricing transparency so all applicable taxes and fees are clearly itemized prior to checkout with zero hidden charges.',
                            ],
                            [
                                'q' => $locale == 'ar' ? 'كيف يتم تأكيد حجوزات الطيران والفنادق؟' : 'How are flight and hotel bookings confirmed?',
                                'a' => $locale == 'ar'
                                    ? 'بمجرد إتمام عملية الدفع الإلكتروني يتم إصدار التذاكر وقسائم الفنادق بشكل فوري وإرسالها لبريدك الإلكتروني ولوحة حسابك.'
                                    : 'Once online payment completes, e-tickets and hotel vouchers are issued immediately and delivered to your email and customer dashboard.',
                            ],
                            [
                                'q' => $locale == 'ar' ? 'كيف يمكنني التواصل مع فريق خدمة العملاء؟' : 'How can I reach your customer support team?',
                                'a' => $locale == 'ar'
                                    ? 'فريقنا متاح على مدار الساعة عبر الهاتف والبريد الإلكتروني ومن خلال نظام التذاكر داخل حساب العميل.'
                                    : 'Our support specialists are available 24/7 via phone, email, and the built-in support ticket system inside your customer dashboard.',
                            ],
                        ];
                    @endphp

                    <div class="fe-faq-accordion" id="aboutFaqAccordion">
                        @if(isset($questions) && count($questions) > 0)
                            @foreach($questions as $qIndex => $q)
                            <div class="fe-faq-item {{ $qIndex === 0 ? 'open' : '' }}">
                                <button type="button" class="fe-faq-trigger" aria-expanded="{{ $qIndex === 0 ? 'true' : 'false' }}">
                                    <span class="fe-faq-title-wrap">
                                        <span class="fe-faq-num">{{ str_pad($qIndex + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                        <span>{{ $locale == 'ar' ? ($q->question_ar ?? $q->question_en) : ($q->question_en ?? $q->question_ar) }}</span>
                                    </span>
                                    <span class="fe-faq-icon"><i class="fas fa-chevron-down"></i></span>
                                </button>
                                <div class="fe-faq-panel">
                                    <p>{{ $locale == 'ar' ? ($q->answer_ar ?? $q->answer_en) : ($q->answer_en ?? $q->answer_ar) }}</p>
                                </div>
                            </div>
                            @endforeach
                        @else
                            @foreach($defaultAboutFaqs as $qIndex => $faq)
                            <div class="fe-faq-item {{ $qIndex === 0 ? 'open' : '' }}">
                                <button type="button" class="fe-faq-trigger" aria-expanded="{{ $qIndex === 0 ? 'true' : 'false' }}">
                                    <span class="fe-faq-title-wrap">
                                        <span class="fe-faq-num">{{ str_pad($qIndex + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                        <span>{{ $faq['q'] }}</span>
                                    </span>
                                    <span class="fe-faq-icon"><i class="fas fa-chevron-down"></i></span>
                                </button>
                                <div class="fe-faq-panel">
                                    <p>{{ $faq['a'] }}</p>
                                </div>
                            </div>
                            @endforeach
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ═══ 7. LUXURY CTA BANNER ═══ --}}
    <section class="fe-section">
        <div class="fe-container">
            <div class="fe-newsletter fe-newsletter-luxury">
                <div class="fe-newsletter-decor"><i class="fas fa-compass"></i></div>
                <div class="fe-newsletter-grid">
                    <div class="fe-newsletter-copy">
                        <span class="fe-newsletter-badge"><i class="fas fa-plane-departure"></i> {{ __('Start Your Journey') }}</span>
                        <h2 class="fe-newsletter-title">{{ __('Ready to Start Your Adventure?') }}</h2>
                        <p class="fe-newsletter-desc">{{ __('Browse our tour packages and find the perfect trip for you.') }}</p>
                    </div>
                    <div style="display:flex;gap:var(--space-4);justify-content:flex-end;flex-wrap:wrap;position:relative">
                        <a href="{{ route('trips.index') }}" class="fe-btn fe-btn-accent fe-btn-lg">
                            <i class="fas fa-suitcase-rolling"></i> {{ __('Explore Trips') }}
                        </a>
                        <a href="{{ route('flights') }}" class="fe-btn fe-btn-glass fe-btn-lg">
                            <i class="fas fa-plane"></i> {{ __('Book a Flight') }}
                        </a>
                        <a href="{{ route('hotels') }}" class="fe-btn fe-btn-glass fe-btn-lg">
                            <i class="fas fa-hotel"></i> {{ __('Search Hotels') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Animated About Stats Counters
    const counters = document.querySelectorAll('.fe-about-counter[data-target]');
    if (counters.length && 'IntersectionObserver' in window) {
        const counterObserver = new IntersectionObserver((entries, obs) => {
            entries.forEach(entry => {
                if (!entry.isIntersecting) return;
                const el = entry.target;
                const target = parseInt(el.dataset.target || '0', 10);
                if (!target || target <= 0) {
                    obs.unobserve(el);
                    return;
                }
                const duration = 1200;
                const startTime = performance.now();
                function tick(now) {
                    const progress = Math.min((now - startTime) / duration, 1);
                    const eased = 1 - Math.pow(1 - progress, 3);
                    el.textContent = Math.round(eased * target).toLocaleString();
                    if (progress < 1) requestAnimationFrame(tick);
                }
                requestAnimationFrame(tick);
                obs.unobserve(el);
            });
        }, { threshold: 0.3 });
        counters.forEach(c => counterObserver.observe(c));
    }

    // 2. Interactive FAQ Accordion
    const faqItems = document.querySelectorAll('#aboutFaqAccordion .fe-faq-item');
    faqItems.forEach(item => {
        const trigger = item.querySelector('.fe-faq-trigger');
        if (!trigger) return;
        trigger.addEventListener('click', () => {
            const isOpen = item.classList.contains('open');
            faqItems.forEach(other => {
                other.classList.remove('open');
                const btn = other.querySelector('.fe-faq-trigger');
                if (btn) btn.setAttribute('aria-expanded', 'false');
            });
            if (!isOpen) {
                item.classList.add('open');
                trigger.setAttribute('aria-expanded', 'true');
            }
        });
    });
});
</script>
@endpush
