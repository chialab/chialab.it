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

/**
 * Scroll reveal: elements of `[data-reveal]` blocks (the block itself with `data-reveal="self"`)
 * fade in when they enter the viewport, staggered when several appear together.
 * Classes are added by script only, so without JS everything stays visible.
 */
const revealTargets = (block: HTMLElement) =>
    block.dataset.reveal === 'self'
        ? [block]
        : Array.from(
              block.querySelectorAll<HTMLElement>(':scope > h2, :scope > .row.end, :scope > :not(h2, .row.end) > *')
          );

const revealObserver = new IntersectionObserver(
    (entries) => {
        entries
            .filter((entry) => entry.isIntersecting)
            .forEach((entry, index) => {
                const target = entry.target as HTMLElement;
                target.style.setProperty('--reveal-delay', `${Math.min(index, 8) * 80}ms`);
                target.classList.add('is-revealed');
                revealObserver.unobserve(target);
            });
    },
    { rootMargin: '0px 0px -10% 0px' }
);

document.querySelectorAll<HTMLElement>('[data-reveal]').forEach((block) => {
    revealTargets(block).forEach((target) => {
        target.classList.add('reveal');
        revealObserver.observe(target);
    });
});
