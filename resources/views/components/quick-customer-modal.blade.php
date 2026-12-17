<div class="modal fade" id="quickCustomerModal" tabindex="-1" aria-labelledby="quickCustomerModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="quickCustomerModalLabel">{{ __('dashboard.add_customer') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" style="margin: 0;"></button>
            </div>
            <div class="modal-body">
                <div id="quickCustomerError" class="alert alert-danger d-none"></div>
                <div class="mb-3">
                    <label for="quick_customer_name" class="form-label">{{ __('dashboard.name') }} *</label>
                    <input type="text" id="quick_customer_name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="quick_customer_email" class="form-label">{{ __('dashboard.email') }}</label>
                    <input type="email" id="quick_customer_email" class="form-control">
                </div>
                <div class="mb-3">
                    <label for="quick_customer_phone" class="form-label">{{ __('dashboard.phone') }} *</label>
                    <input type="text" id="quick_customer_phone" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label for="quick_customer_address" class="form-label">{{ __('dashboard.address') }}</label>
                    <input type="text" id="quick_customer_address" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('dashboard.cancel') }}</button>
                <button type="button" id="quickCustomerSubmit" class="btn btn-primary">{{ __('dashboard.save') }}</button>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        $('#customer_id').select2({
            width: '100%',
            placeholder: @json(__('dashboard.walk_in_customer'))
        });

        const modalElement = document.getElementById('quickCustomerModal');
        const errorElement = document.getElementById('quickCustomerError');

        document.getElementById('quickCustomerSubmit').addEventListener('click', function () {
            errorElement.classList.add('d-none');

            fetch(@json(route('customer.quick-create')), {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': @json(csrf_token())
                },
                body: JSON.stringify({
                    name: document.getElementById('quick_customer_name').value,
                    email: document.getElementById('quick_customer_email').value,
                    phone: document.getElementById('quick_customer_phone').value,
                    address: document.getElementById('quick_customer_address').value
                })
            }).then(async response => {
                const data = await response.json();
                if (!response.ok) {
                    throw data;
                }

                const option = new Option(data.name, data.id, true, true);
                document.getElementById('customer_id').add(option);
                $('#customer_id').trigger('change');
                bootstrap.Modal.getOrCreateInstance(modalElement).hide();
                modalElement.querySelectorAll('input').forEach(input => input.value = '');
            }).catch(error => {
                const messages = error.errors
                    ? Object.values(error.errors).flat()
                    : [error.message || @json(__('dashboard.customer_could_not_be_added'))];
                const message = messages.join('\n');
                errorElement.textContent = message;
                errorElement.classList.remove('d-none');
            });
        });
    });
</script>
