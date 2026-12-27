const inputPesan = document.getElementById('pesan');
const charCount = document.getElementById('charCount');
const formChat = document.getElementById('formChat');
if (formChat) {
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
}
const formQuest = document.getElementById('formQuest');
if (formQuest) {
    formQuest.addEventListener('submit', function (e) {
        let valid = true;

        const judul = document.getElementById('judul_misi');
        const desk = document.getElementById('deskripsi');

        if (!judul.value.trim()) {
            judul.classList.add('is-invalid');
            valid = false;
        } else {
            judul.classList.remove('is-invalid');
        }

        if (!desk.value.trim()) {
            desk.classList.add('is-invalid');
            valid = false;
        } else {
            desk.classList.remove('is-invalid');
        }

        if (!valid) {
            e.preventDefault();
        }
    });
}