        @auth
            @if ($duocDanhGia)
                @php
                    $soSaoDangChon = (int) old('so_sao', $danhGiaCuaToi->so_sao ?? 5);
                    $hienFormDanhGia = $errors->has('so_sao') || $errors->has('binh_luan');
                @endphp
                <form id="review-form" method="POST"
                      action="{{ url('/phim/' . $phim->id . '/danh-gia') }}"
                      class="panel review-form-panel {{ $hienFormDanhGia ? '' : 'is-hidden' }}"
                      data-star-rating-form
                      data-review-form-panel>
                    @csrf
                    <h4>{{ $danhGiaCuaToi ? 'Sửa đánh giá của bạn' : 'Viết đánh giá' }}</h4>
                    <label id="star-rating-label">Số sao</label>
                    <input type="hidden" name="so_sao" value="{{ $soSaoDangChon }}" data-star-rating-input>
                    <div class="star-rating" role="radiogroup" aria-labelledby="star-rating-label">
                        @for ($i = 1; $i <= 5; $i++)
                            <button class="star-rating-button {{ $i <= $soSaoDangChon ? 'active' : '' }}" type="button" role="radio" aria-checked="{{ $i === $soSaoDangChon ? 'true' : 'false' }}" aria-label="{{ $i }} sao" tabindex="{{ $i === $soSaoDangChon ? '0' : '-1' }}" data-star-value="{{ $i }}">★</button>
                        @endfor
                        <span class="star-rating-text" data-star-rating-text>{{ $soSaoDangChon }}/5 sao</span>
                    </div>
                    <noscript><label for="review-score">Chọn số sao</label><select id="review-score" name="so_sao">@for ($i = 1; $i <= 5; $i++)<option value="{{ $i }}" @selected($i === $soSaoDangChon)>{{ $i }} sao</option>@endfor</select></noscript>
                    <label class="review-comment-label" for="review-comment">Bình luận</label>
                    <textarea id="review-comment" name="binh_luan" rows="4" maxlength="2000">{{ old('binh_luan', $danhGiaCuaToi->binh_luan ?? '') }}</textarea>
                    <div class="actions"><button class="btn btn-primary" type="submit">Lưu đánh giá</button></div>
                </form>
            @else
                <p id="film-review-permission" class="film-review-permission">Bạn có thể đánh giá sau khi đã mua vé và suất chiếu kết thúc.</p>
            @endif
        @else
            <p id="film-review-permission" class="film-review-permission"><a class="btn" href="{{ route('login') }}">Đăng nhập để đánh giá</a></p>
        @endauth
            
