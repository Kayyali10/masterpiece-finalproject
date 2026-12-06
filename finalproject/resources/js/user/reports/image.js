
const ALLOWED_TYPES = [
    'image/jpeg',
    'image/png',
    'image/webp'
];

const MAX_INPUT_SIZE = 20 * 1024 * 1024;
const MAX_OUTPUT_SIZE = 5 * 1024 * 1024;
const MAX_DIMENSION = 2048;

export async function prepareReportImage(file) {
    if (!file || !ALLOWED_TYPES.includes(file.type)) {
        throw new Error('يرجى اختيار صورة بصيغة JPG أو PNG أو WEBP.');
    }

    if (file.size > MAX_INPUT_SIZE) {
        throw new Error('يجب ألا يتجاوز حجم الصورة الأصلية 20 MB.');
    }

    const url = URL.createObjectURL(file);

    try {
        const image = new Image();

        image.src = url;

        await image.decode();

        if (image.width * image.height > 40000000) {
            throw new Error('أبعاد الصورة كبيرة جدًا.');
        }

        const scale = Math.min(
            1,
            MAX_DIMENSION / Math.max(image.width, image.height)
        );

        const canvas = document.createElement('canvas');

        canvas.width = Math.max(1, Math.round(image.width * scale));
        canvas.height = Math.max(1, Math.round(image.height * scale));

        const context = canvas.getContext('2d');

        if (!context) {
            throw new Error('تعذر معالجة الصورة.');
        }

        context.fillStyle = '#FFFFFF';

        context.fillRect(
            0,
            0,
            canvas.width,
            canvas.height
        );

        context.drawImage(
            image,
            0,
            0,
            canvas.width,
            canvas.height
        );

        const blob = await new Promise(resolve => {
            canvas.toBlob(resolve, 'image/jpeg', 0.9);
        });

        canvas.width = 0;
        canvas.height = 0;

        if (!blob || blob.size > MAX_OUTPUT_SIZE) {
            throw new Error('تعذر ضغط الصورة إلى الحجم المطلوب.');
        }

        return new File([blob], 'report-image.jpg', {
            type: 'image/jpeg'
        });

    } finally {
        URL.revokeObjectURL(url);
    }
}

export function formatImageSize(size) {
    if (size < 1024 * 1024) {
        return `${(size / 1024).toFixed(1)} KB`;
    }

    return `${(size / 1024 / 1024).toFixed(2)} MB`;
}
