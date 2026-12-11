(function ($) {
    'use strict';

    $(function () {
        document.querySelectorAll('[data-product-image]').forEach(function (image) {
            image.addEventListener('error', function () {
                const fallback = image.dataset.fallbackSrc;
                if (fallback && image.getAttribute('src') !== fallback) {
                    image.setAttribute('src', fallback);
                }
            });
        });

        $('[data-confirm]').on('click', function (event) {
            if (!window.confirm($(this).data('confirm'))) {
                event.preventDefault();
            }
        });

        $('.search-form input').on('keydown', function (event) {
            if (event.key === 'Escape') {
                $(this).val('');
            }
        });

        $('.mobile-nav-toggle').on('click', function () {
            const expanded = $(this).attr('aria-expanded') === 'true';
            $(this).attr('aria-expanded', String(!expanded));
            $('#primary-navigation').toggleClass('is-open', !expanded);
        });

        function validatePasswordConfirmation() {
            const confirmation = document.querySelector('[data-password-confirm]');
            const password = document.querySelector('[data-password]');
            if (confirmation) confirmation.setCustomValidity(password && confirmation.value !== password.value ? 'Passwords do not match.' : '');
        }
        $('[data-password-confirm], [data-password]').on('input', validatePasswordConfirmation);

        $('[data-password-toggle]').on('click', function () {
            const button = this;
            const password = document.getElementById(button.getAttribute('aria-controls'));
            if (!password) return;
            const showPassword = password.type === 'password';
            password.type = showPassword ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(showPassword));
            button.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
            button.textContent = showPassword ? 'Hide' : 'Show';
        });

        $('.checkout-main-form [data-checkout-action]').on('click', function () {
            const form = this.form;
            if (!form) return;
            let actionField = form.querySelector('[data-checkout-action-field]');
            if (!actionField) {
                actionField = document.createElement('input');
                actionField.type = 'hidden';
                actionField.name = 'form_action';
                actionField.dataset.checkoutActionField = 'true';
                form.appendChild(actionField);
            }
            actionField.value = this.dataset.checkoutAction;
            form.submit();
        });

        $('.gallery-thumbnail').on('click', function () {
            const button = this;
            const mainImage = document.querySelector('[data-product-main-image]');
            if (!mainImage) return;
            mainImage.src = button.dataset.galleryImage;
            mainImage.alt = button.dataset.galleryAlt;
            $('.gallery-thumbnail').attr('aria-pressed', 'false');
            button.setAttribute('aria-pressed', 'true');
        });

        let suggestionTimer;
        $('#site-search').on('input', function () {
            const input = this;
            window.clearTimeout(suggestionTimer);
            suggestionTimer = window.setTimeout(function () {
                const query = input.value.trim();
                if (query.length < 2) {
                    $('#search-suggestions').empty();
                    return;
                }
                $.getJSON($(input).data('suggestions-url'), { q: query })
                    .done(function (suggestions) {
                        const list = $('#search-suggestions').empty();
                        suggestions.forEach(function (name) {
                            $('<option>').val(name).appendTo(list);
                        });
                    });
            }, 180);
        });

        $('[data-wishlist-form]').on('submit', function (event) {
            event.preventDefault();
            const form = this;
            const button = form.querySelector('button[type="submit"]');
            button.disabled = true;
            fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json' },
                credentials: 'same-origin'
            }).then(function (response) {
                return response.json().then(function (body) {
                    if (response.status === 401 && body.login) {
                        window.location.href = body.login;
                        return;
                    }
                    if (!response.ok) {
                        throw new Error(body.error || 'Could not update wishlist.');
                    }
                    button.classList.toggle('is-wishlisted', body.saved);
                    button.textContent = body.saved ? '♥' : '♡';
                    button.setAttribute('aria-label', body.saved ? 'Remove from wishlist' : 'Add to wishlist');
                    const region = document.querySelector('.site-live-region');
                    if (region) region.textContent = body.message;
                });
            }).catch(function (error) {
                const region = document.querySelector('.site-live-region');
                if (region) region.textContent = error.message;
            }).finally(function () {
                button.disabled = false;
            });
        });

        $('[data-online-checkout]').on('click', function () {
            const button = this;
            const form = button.form;
            if (!form.reportValidity()) return;
            button.disabled = true;
            button.dataset.originalText = button.textContent;
            button.textContent = 'Connecting to secure checkout…';
            fetch(button.dataset.paymentUrl, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json' },
                credentials: 'same-origin'
            }).then(function (response) {
                return response.json().then(function (body) {
                    if (!response.ok) throw new Error(body.error || 'Could not start secure checkout.');
                    const gateway = new window.Razorpay({
                        key: body.key_id,
                        order_id: body.order_id,
                        amount: body.amount,
                        currency: body.currency,
                        name: 'Big Bazaar',
                        description: 'Your Big Bazaar order',
                        prefill: body.prefill,
                        handler: function (result) {
                            Object.keys(result).forEach(function (name) {
                                const input = document.createElement('input');
                                input.type = 'hidden';
                                input.name = name;
                                input.value = result[name];
                                form.appendChild(input);
                            });
                            const intent = document.createElement('input');
                            intent.type = 'hidden';
                            intent.name = 'form_action';
                            intent.value = 'verify_razorpay';
                            form.appendChild(intent);
                            form.submit();
                        },
                        modal: {
                            ondismiss: function () {
                                button.disabled = false;
                                button.textContent = button.dataset.originalText;
                            }
                        },
                        theme: { color: '#245c4b' }
                    });
                    gateway.open();
                });
            }).catch(function (error) {
                const region = document.querySelector('.site-live-region');
                if (region) region.textContent = error.message;
                window.alert(error.message);
                button.disabled = false;
                button.textContent = button.dataset.originalText;
            });
        });

        $('form:not([data-wishlist-form]):not([data-online-form])').on('submit', function (event) {
            const submitter = event.originalEvent && event.originalEvent.submitter;
            if (submitter && submitter.dataset.onlineCheckout !== undefined) return;
            if (this.dataset.noLoading !== undefined || !this.checkValidity()) return;
            if (submitter) {
                if (submitter.name) {
                    const submittedValue = document.createElement('input');
                    submittedValue.type = 'hidden';
                    submittedValue.name = submitter.name;
                    submittedValue.value = submitter.value;
                    this.appendChild(submittedValue);
                }
                submitter.disabled = true;
                submitter.dataset.originalText = submitter.textContent;
                submitter.textContent = 'Please wait…';
            }
        });
    });
})(jQuery);
