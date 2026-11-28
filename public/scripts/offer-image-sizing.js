(() => {
    if (!CSS.supports('object-view-box', 'inset(0)')) return;

    const boundsBySource = new Map();

    function findBounds(image) {
        const scale = Math.min(1, 256 / Math.max(image.naturalWidth, image.naturalHeight));
        const canvas = document.createElement('canvas');
        const width = canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
        const height = canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));
        const context = canvas.getContext('2d');
        context.drawImage(image, 0, 0, width, height);

        const pixels = context.getImageData(0, 0, width, height).data;
        let left = width, top = height, right = 0, bottom = 0;
        for (let y = 0; y < height; y++) {
            for (let x = 0; x < width; x++) {
                if (pixels[(y * width + x) * 4 + 3] < 64) continue;
                left = Math.min(left, x);
                top = Math.min(top, y);
                right = Math.max(right, x + 1);
                bottom = Math.max(bottom, y + 1);
            }
        }

        if (left >= right || top >= bottom || (left === 0 && top === 0 && right === width && bottom === height)) {
            return null;
        }

        // Keep one sampled pixel around the subject for antialiased edges.
        const insets = [top / height, (width - right) / width, (height - bottom) / height, left / width];
        return 'inset(' + insets.map((value, index) => {
            const dimension = index % 2 === 0 ? height : width;
            return Math.max(0, 100 * (value - 1 / dimension)).toFixed(2) + '%';
        }).join(' ') + ')';
    }

    document.querySelectorAll('.small-card_img').forEach((image) => {
        function sizeImage() {
            if (!image.naturalWidth) return;
            const source = image.currentSrc;
            if (!boundsBySource.has(source)) {
                try {
                    boundsBySource.set(source, findBounds(image));
                } catch {
                    boundsBySource.set(source, null);
                }
            }
            const bounds = boundsBySource.get(source);
            if (bounds) {
                image.style.objectViewBox = bounds;
                image.classList.add('small-card_img--trimmed');
            }
        }

        if (image.complete) sizeImage();
        else image.addEventListener('load', sizeImage, { once: true });
    });
})();
