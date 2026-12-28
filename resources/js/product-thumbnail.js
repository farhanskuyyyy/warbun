const selector = '.product-thumbnail > img';

function hideImage(image) {
    image.hidden = true;
    image.removeAttribute('src');
}

document.addEventListener('error', event => {
    if (event.target instanceof HTMLImageElement && event.target.matches(selector)) hideImage(event.target);
}, true);
document.querySelectorAll(selector + '[src]').forEach(image => {
    if (image.complete && !image.naturalWidth) hideImage(image);
});

export function setProductThumbnailImage(thumbnail, url) {
    const image = thumbnail.querySelector('img');
    if (typeof url !== 'string' || !url) {
        hideImage(image);
        return;
    }
    if (image.getAttribute('src') !== url) image.src = url;
    image.hidden = false;
}

export function productThumbnail(url) {
    const thumbnail = document.getElementById('product-thumbnail').content.firstElementChild.cloneNode(true);
    setProductThumbnailImage(thumbnail, url);
    return thumbnail;
}
