import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';

window.Swal = Swal;

document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-swal-confirm')) {
        return;
    }

    if (form.dataset.swalConfirmed === 'true') {
        delete form.dataset.swalConfirmed;
        return;
    }

    event.preventDefault();

    const submitter = event.submitter;
    const result = await Swal.fire({
        title: form.dataset.swalTitle || 'Konfirmasi tindakan',
        text: form.dataset.swalConfirm,
        icon: form.dataset.swalIcon || 'warning',
        showCancelButton: true,
        confirmButtonText: form.dataset.swalConfirmLabel || 'Ya, lanjutkan',
        cancelButtonText: 'Batal',
        reverseButtons: true,
        focusCancel: true,
    });

    if (result.isConfirmed) {
        form.dataset.swalConfirmed = 'true';
        if (submitter instanceof HTMLElement) {
            form.requestSubmit(submitter);
        } else {
            form.requestSubmit();
        }
    }
});
