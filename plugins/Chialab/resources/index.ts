import { openModal } from '@chialab/cdk';
import { delegateEventListener } from '@chialab/dna';

/**
 * Plain text of an HTML string (tags dropped, entities decoded).
 */
const htmlToText = (html = '') => new DOMParser().parseFromString(html, 'text/html').body.textContent?.trim() ?? '';

/**
 * The image to show in the modal: `data-modal-src` (a bigger version) or the image itself,
 * with the text of `data-modal-caption` (HTML) as caption.
 */
const modalImage = (image: HTMLImageElement) => ({
    src: image.dataset.modalSrc || image.src,
    caption: htmlToText(image.dataset.modalCaption),
});

delegateEventListener(document.body, 'click', 'img[data-modal]', (event, target) => {
    const group = (target as HTMLElement).dataset.modal as string;
    const images = Array.from(
        document.querySelectorAll<HTMLImageElement>(`img[data-modal="${CSS.escape(group)}"]`)
    ).map(modalImage);

    openModal(images, modalImage(target as HTMLImageElement).src);
});

delegateEventListener(document.body, 'click', 'a.back', (event) => {
    if (history.length) {
        event.preventDefault();
        history.back();
    }
});
