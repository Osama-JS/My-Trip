@if(isset($rooms['options']) && count($rooms['options']) > 0)
    <div class="fe-rooms-container">
        <h4 class="fe-rooms-title">{{ __('Available Room Types') }}</h4>
        <div class="fe-rooms-list">
            @foreach($rooms['options'] as $option)
                <div class="fe-room-row">
                    <div class="fe-room-info">
                        <div class="fe-room-name">{{ $option['room_name'] ?? __('Standard Room') }}</div>
                        <div class="fe-room-meta">
                            <span class="fe-meta-item fe-meta-item--board">
                                <i class="fas fa-utensils"></i>
                                <span>{{ $option['board_type'] ?? __('Room Only') }}</span>
                            </span>
                            @if(isset($option['cancel_policy']))
                                <span class="fe-meta-item fe-meta-item--refund">
                                    <i class="fas fa-info-circle"></i>
                                    <span>{{ $option['cancel_policy'] }}</span>
                                </span>
                            @endif
                        </div>
                    </div>
                    <div class="fe-room-price">
                        <div class="fe-price">
                            <span class="currency">{{ $rooms['currency'] ?? 'SAR' }}</span>
                            <span class="amount">{{ number_format($option['net_price'] ?? 0, 2) }}</span>
                        </div>
                        <p class="fe-price-note">{{ __('Total for 1 room, :n nights', ['n' => $nights ?? 1]) }}</p>
                        <p class="fe-price-avg">{{ __('Avg :p / night', ['p' => number_format(($option['net_price'] ?? 0) / max(1, (int)($nights ?? 1)), 2)]) }}</p>
                    </div>
                    <div class="fe-room-action">
                        <button type="button" class="fe-btn fe-btn-primary book-room-btn"
                                data-rate-basis-id="{{ $option['rate_basis_id'] }}"
                                data-session-id="{{ $hotelDetails['sessionId'] }}"
                                data-product-id="{{ $hotelDetails['productId'] }}"
                                data-token-id="{{ $hotelDetails['tokenId'] }}"
                                data-hotel-name="{{ $rooms['hotel_name'] ?? '' }}"
                                data-room-name="{{ $option['room_name'] ?? '' }}"
                                data-total-amount="{{ $option['net_price'] ?? 0 }}"
                                data-currency="{{ $rooms['currency'] ?? 'SAR' }}"
                                data-board-type="{{ $option['board_type'] ?? '' }}">
                            {{ __('Book Now') }}
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <style>
        .fe-rooms-container .fe-rooms-title {
            font-size: 1.15rem;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 14px;
        }
        .fe-rooms-container .fe-rooms-list {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
        .fe-rooms-container .fe-room-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            padding: 18px 20px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.03);
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .fe-rooms-container .fe-room-row:hover {
            border-color: rgba(37, 99, 235, 0.35);
            box-shadow: 0 8px 22px rgba(15, 23, 42, 0.06);
        }
        .fe-rooms-container .fe-room-info {
            flex: 1;
            min-width: 0;
        }
        .fe-rooms-container .fe-room-name {
            font-size: 1.02rem;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 8px;
            line-height: 1.35;
        }
        .fe-rooms-container .fe-room-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .fe-rooms-container .fe-meta-item {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 0.78rem;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 999px;
        }
        .fe-rooms-container .fe-meta-item--board {
            background: #f1f5f9;
            color: #475569;
        }
        .fe-rooms-container .fe-meta-item--refund {
            background: #dcfce7;
            color: #15803d;
        }
        .fe-rooms-container .fe-room-price {
            text-align: end;
            padding-inline-start: 18px;
            border-inline-start: 1px solid #e2e8f0;
            flex-shrink: 0;
        }
        .fe-rooms-container .fe-price {
            display: inline-flex;
            align-items: baseline;
            gap: 5px;
            color: var(--primary, #2563eb);
            font-weight: 900;
        }
        .fe-rooms-container .fe-price .currency {
            font-size: 0.85rem;
            font-weight: 700;
        }
        .fe-rooms-container .fe-price .amount {
            font-size: 1.45rem;
            line-height: 1.2;
        }
        .fe-rooms-container .fe-price-note {
            font-size: 0.74rem;
            color: #64748b;
            margin: 2px 0 0;
        }
        .fe-rooms-container .fe-price-avg {
            font-size: 0.74rem;
            color: #64748b;
            margin: 2px 0 0;
            font-weight: 600;
        }
        .fe-rooms-container .fe-room-action {
            flex-shrink: 0;
        }
        .fe-rooms-container .book-room-btn {
            min-height: 46px;
            padding: 0 22px;
            border-radius: 12px;
            font-weight: 800;
            white-space: nowrap;
        }

        @media (max-width: 768px) {
            .fe-rooms-container .fe-room-row {
                flex-direction: column;
                align-items: stretch;
                padding: 16px;
                gap: 12px;
            }
            .fe-rooms-container .fe-room-price {
                text-align: start;
                padding-inline-start: 0;
                border-inline-start: none;
                padding-top: 12px;
                border-top: 1px dashed #cbd5e1;
                display: flex;
                align-items: baseline;
                justify-content: space-between;
                flex-wrap: wrap;
                gap: 4px 10px;
            }
            .fe-rooms-container .fe-price-note {
                width: 100%;
                order: -1;
                margin: 0;
            }
            .fe-rooms-container .fe-room-action,
            .fe-rooms-container .book-room-btn {
                width: 100%;
                justify-content: center;
            }
        }

        html[data-theme="dark"] .fe-rooms-container .fe-rooms-title,
        html[data-theme="dark"] .fe-rooms-container .fe-room-name {
            color: #f8fafc;
        }
        html[data-theme="dark"] .fe-rooms-container .fe-room-row {
            background: #1e293b;
            border-color: #334155;
        }
        html[data-theme="dark"] .fe-rooms-container .fe-meta-item--board {
            background: #0f172a;
            color: #cbd5e1;
        }
        html[data-theme="dark"] .fe-rooms-container .fe-room-price {
            border-color: #334155;
        }
        html[data-theme="dark"] .fe-rooms-container .fe-price-note,
        html[data-theme="dark"] .fe-rooms-container .fe-price-avg {
            color: #94a3b8;
        }
    </style>
@else
    <div class="fe-alert fe-alert-warning">
        <i class="fas fa-exclamation-triangle"></i>
        {{ __('No rooms available for the selected dates. Please try different dates.') }}
    </div>
@endif
