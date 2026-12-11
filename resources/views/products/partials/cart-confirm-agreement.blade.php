<input type="hidden" name="review_token" value="{{ $reviewToken }}">
<div class="cart-confirm-agreement">
    <label><input type="checkbox" name="terms_accepted" value="1" required aria-describedby="cart-confirm-terms">反社会勢力排除条項に同意します。</label>
</div>
<div class="cart-confirm-terms" id="cart-confirm-terms" tabindex="0">
    <strong>反社会的勢力の排除</strong>
    <p>1. 反社会的勢力との関係について</p>
    <p>お客様は、当社に対し、以下の事項を表明し、将来にわたって遵守することを確約します。</p>
</div>
@push('scripts')
    <script>
        const cartConfirmationForm = document.querySelector('.confirm-submit-form');
        const cartAgreement = cartConfirmationForm.elements.terms_accepted;
        const cartConfirmButton = cartConfirmationForm.querySelector('button[type="submit"]');

        function updateCartConfirmButton() {
            cartConfirmButton.disabled = !cartAgreement.checked;
        }
        cartAgreement.addEventListener('change', updateCartConfirmButton);
        window.addEventListener('pageshow', updateCartConfirmButton);
        updateCartConfirmButton();
    </script>
@endpush
