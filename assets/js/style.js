const inputPesan = document.getElementById('pesan');
const charCount = document.getElementById('charCount');
const formChat = document.getElementById('formChat');

inputPesan.addEventListener('input', function () {
    charCount.textContent = this.value.length + ' / 150 karakter';
    if (this.value.trim() !== '') {
        this.classList.remove('is-invalid');
    }
});

formChat.addEventListener('submit', function (e) {
    if (!inputPesan.value.trim()) {
        inputPesan.classList.add('is-invalid');
        e.preventDefault();
    }
});