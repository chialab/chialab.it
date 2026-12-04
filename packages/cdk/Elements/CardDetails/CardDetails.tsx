import { Component, customElement, listen, state } from '@chialab/dna';
import { ButtonVariant } from '@chialab/dna-button';
import { __ } from '@chialab/dna-i18n';

@customElement('cl-card-details')
export class CardDetails extends Component {
    @state({
        type: Boolean,
        attribute: ':expanded',
    })
    expanded = false;

    /**
     * Whether the collapsed description is cut by the line clamp.
     */
    @state({
        type: Boolean,
    })
    truncated = false;

    private resizeObserver = new ResizeObserver(() => this.measureTruncation());

    get cardDescriptionElement() {
        const details = this.realm.childNodes.find(
            (node) => node.nodeType === Node.ELEMENT_NODE && (node as HTMLElement).getAttribute('slot') === 'details'
        ) as HTMLElement;
        return details?.querySelector('.card__description');
    }

    /**
     * Whether expanding the card shows something more: related content (media, see also...),
     * further paragraphs of the description, or the part of it cut by the line clamp.
     */
    get hasHiddenContent() {
        const element = this.cardDescriptionElement;
        if (!element) {
            return false;
        }
        const children = Array.from(element.children);
        if (children.some((child) => !child.classList.contains('description'))) {
            return true;
        }
        const description = element.querySelector('.description');

        return !!description && (description.children.length > 1 || this.truncated);
    }

    render() {
        return (
            <>
                <slot name="cover" />
                <div class="column w-full p-2">
                    <slot name="details" />
                    {this.expanded && <slot name="extra" />}
                    <div class="row w-full no-wrap justify align-end">
                        <div class="pb-1">
                            <slot name="footer" />
                        </div>
                        {(this.expanded || this.hasHiddenContent) && (
                            <div class="card-details__commands">
                                <button
                                    is="dna-button"
                                    type="button"
                                    class="card-details__toggle"
                                    variant={ButtonVariant.action}
                                    icon={this.expanded ? 'close' : 'plus'}
                                    aria-label={this.expanded ? __('collapse') : __('expand')}
                                />
                            </div>
                        )}
                    </div>
                </div>
            </>
        );
    }

    connectedCallback() {
        super.connectedCallback();
        const element = this.cardDescriptionElement;
        if (element) {
            this.resizeObserver.observe(element);
        }
    }

    disconnectedCallback() {
        super.disconnectedCallback();
        this.resizeObserver.disconnect();
    }

    /**
     * Check whether the collapsed description is cut by the line clamp.
     */
    protected measureTruncation() {
        const element = this.cardDescriptionElement;
        if (!element || this.expanded) {
            return;
        }
        this.truncated = element.scrollHeight > element.clientHeight;
    }

    forceUpdate() {
        super.forceUpdate();

        const element = this.cardDescriptionElement;
        if (!element) {
            return;
        }
        Array.from(element.querySelectorAll('a, button')).forEach((child) => {
            if (this.expanded) {
                child.removeAttribute('tabindex');
            } else {
                child.setAttribute('tabindex', '-1');
            }
        });
        if (this.expanded) {
            element.classList.remove('clamp-4');
        } else {
            element.classList.add('clamp-4');
            this.measureTruncation();
        }
    }

    @listen('click', '.card__cover, .card__title, .card__description .description, .card-details__toggle')
    protected onToggleClick(event: MouseEvent) {
        if ((event.target as HTMLElement).closest('a') || (!this.expanded && !this.hasHiddenContent)) {
            return;
        }
        this.expanded = !this.expanded;
    }
}
