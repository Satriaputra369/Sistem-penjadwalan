const onlyDigits = (value) => value.replace(/\D/g, '').slice(0, 13);

const formatThousands = (digits) => digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

const rawValueFor = (input) => input.closest('[data-rupiah-field]')?.querySelector('[data-rupiah-value]') ?? null;

const caretPositionForDigitCount = (value, digitCount) => {
    if (digitCount === 0) return 0;

    let digitsSeen = 0;
    for (let index = 0; index < value.length; index++) {
        if (/\d/.test(value[index])) digitsSeen++;
        if (digitsSeen === digitCount) return index + 1;
    }

    return value.length;
};

const updateRupiahInput = (input, preserveCaret = false) => {
    const hiddenInput = rawValueFor(input);
    const selectionStart = preserveCaret ? input.selectionStart : null;
    const digitsBeforeCaret = selectionStart === null
        ? null
        : onlyDigits(input.value.slice(0, selectionStart)).length;
    const digits = onlyDigits(input.value);
    const formattedValue = formatThousands(digits);

    input.value = formattedValue;
    if (hiddenInput) hiddenInput.value = digits;

    if (preserveCaret && digitsBeforeCaret !== null) {
        const caretPosition = caretPositionForDigitCount(formattedValue, digitsBeforeCaret);
        input.setSelectionRange(caretPosition, caretPosition);
    }
};

const initializeRupiahInput = (input) => {
    let field = input.closest('[data-rupiah-field]');
    if (!field) {
        field = document.createElement('span');
        input.before(field);
        field.append(input);
    }
    field.dataset.rupiahField = '';

    let hiddenInput = rawValueFor(input);
    if (!hiddenInput && input.name) {
        hiddenInput = document.createElement('input');
        hiddenInput.type = 'hidden';
        hiddenInput.name = input.dataset.rupiahName || input.name;
        hiddenInput.dataset.rupiahValue = '';
        input.after(hiddenInput);
    }
    input.removeAttribute('name');

    input.type = 'text';
    input.inputMode = 'numeric';
    input.autocomplete = 'off';

    if (input.value === '' && hiddenInput?.value && hiddenInput.value !== '0') {
        input.value = hiddenInput.value;
    }

    updateRupiahInput(input);
};

document.querySelectorAll('.input-rupiah').forEach(initializeRupiahInput);

document.addEventListener('input', (event) => {
    if (event.target.matches('.input-rupiah')) {
        updateRupiahInput(event.target, true);
    }
}, true);

document.addEventListener('submit', (event) => {
    event.target.querySelectorAll('.input-rupiah').forEach((input) => {
        updateRupiahInput(input);
    });
}, true);

window.initializeRupiahInput = initializeRupiahInput;
