import { render } from '@chialab/dna';
import { Backdrop } from '@chialab/dna-backdrop';
import { ControlsList, Slideshow } from '@chialab/dna-slideshow';

/**
 * An image to show in the modal, with an optional plain text caption.
 */
export type ModalImage = string | { src: string; caption?: string };

export function openModal(images: ModalImage[], currentSrc?: string) {
    const items = images.map((image) => (typeof image === 'string' ? { src: image, caption: '' } : image));
    const current = Math.max(
        0,
        items.findIndex((item) => item.src === currentSrc)
    );
    const backdrop = new Backdrop();
    const slideshow = new Slideshow();
    document.body.appendChild(backdrop);

    render(
        <dna-slideshow
            ref={slideshow}
            class="mono"
            controls
            current={current}
            controlsList={[ControlsList.noarrows, ControlsList.noplayback]}>
            {items.map((item) =>
                item.caption ? (
                    <figure class="modal-figure">
                        <img
                            src={item.src}
                            alt=""
                        />
                        <figcaption class="modal-caption sans f-1">{item.caption}</figcaption>
                    </figure>
                ) : (
                    <img
                        src={item.src}
                        alt=""
                    />
                )
            )}
        </dna-slideshow>,
        backdrop
    );

    backdrop.show();
    backdrop.addEventListener('close', () => {
        // wait animation end
        setTimeout(() => {
            backdrop.remove();
        }, 500);
    });

    setTimeout(() => {
        slideshow.focus();
    });
}
