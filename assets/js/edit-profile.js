document.addEventListener('DOMContentLoaded', function () {
    const triggerUpload = document.getElementById('triggerUpload');
    const fotoInput = document.getElementById('hiddenFotoInput');
    const previewAvatar = document.getElementById('previewAvatar');
    const defaultAvatar = document.getElementById('defaultAvatarContainer');

    const modal = document.getElementById('fotoModal');
    const stepPilih = document.getElementById('stepPilih');
    const stepKamera = document.getElementById('stepKamera');
    const video = document.getElementById('cameraVideo');
    const canvas = document.getElementById('cameraCanvas');

    let stream = null;

    if (!triggerUpload || !fotoInput) return;

    function tampilkanPreview(file) {
        if (!previewAvatar || !file) return;

        const reader = new FileReader();
        reader.onload = function (event) {
            previewAvatar.src = event.target.result;
            previewAvatar.classList.remove('d-none');
            if (defaultAvatar) defaultAvatar.style.display = 'none';
        };
        reader.readAsDataURL(file);
    }

    function tampilkanLangkah(nama) {
        if (stepPilih) stepPilih.hidden = nama !== 'pilih';
        if (stepKamera) stepKamera.hidden = nama !== 'kamera';
    }

    function bukaModal() {
        if (!modal) return;
        tampilkanLangkah('pilih');
        modal.classList.add('is-open');
    }

    function matikanKamera() {
        if (stream) {
            stream.getTracks().forEach(track => track.stop());
            stream = null;
        }
        if (video) video.srcObject = null;
    }

    function tutupModal() {
        matikanKamera();
        if (modal) modal.classList.remove('is-open');
    }

    async function nyalakanKamera() {
        if (!navigator.mediaDevices?.getUserMedia) {
            alert('Kamera tidak tersedia.');
            return;
        }

        try {
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'user' },
                audio: false
            });

            if (!video) return;

            video.srcObject = stream;
            tampilkanLangkah('kamera');
        } catch (error) {
            alert('Tidak bisa mengakses kamera.');
        }
    }

    function jepret() {
        if (!video || !canvas) return;

        if (!video.videoWidth || !video.videoHeight) {
            alert('Kamera belum siap.');
            return;
        }

        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0);

        canvas.toBlob(function (blob) {
            if (!blob) return;

            const file = new File(
                [blob],
                `kamera-${Date.now()}.jpg`,
                { type: 'image/jpeg' }
            );

            const dt = new DataTransfer();
            dt.items.add(file);
            fotoInput.files = dt.files;

            tampilkanPreview(file);
            fotoInput.dispatchEvent(new Event('change', { bubbles: true }));
            tutupModal();
        }, 'image/jpeg', 0.9);
    }

    triggerUpload.addEventListener('click', bukaModal);

    const pilihGaleri = document.getElementById('pilihGaleri');
    const pilihKamera = document.getElementById('pilihKamera');
    const kembaliPilih = document.getElementById('kembaliPilih');
    const jepretButton = document.getElementById('jepret');
    const tutupButton = document.getElementById('tutupModal');

    if (pilihGaleri) pilihGaleri.addEventListener('click', function () {
        tutupModal();
        fotoInput.click();
    });

    if (pilihKamera) pilihKamera.addEventListener('click', nyalakanKamera);
    if (kembaliPilih) kembaliPilih.addEventListener('click', function () {
        matikanKamera();
        tampilkanLangkah('pilih');
    });
    if (jepretButton) jepretButton.addEventListener('click', jepret);
    if (tutupButton) tutupButton.addEventListener('click', tutupModal);

    if (modal) modal.addEventListener('click', function (event) {
        if (event.target === modal) tutupModal();
    });

    fotoInput.addEventListener('change', function (event) {
        if (event.target.files[0]) {
            tampilkanPreview(event.target.files[0]);
        }
    });
});