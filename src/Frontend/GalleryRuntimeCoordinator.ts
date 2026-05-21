/**
 * Frontend Runtime Coordinator
 *
 * Manages gallery instances with lightweight instance controllers.
 * Handles event delegation, state updates, and lifecycle cleanup.
 * Provides zero-coupling communication between gallery instances.
 *
 * @module WCGallery/RuntimeCoordinator
 */

interface GalleryInstance {
  element: HTMLElement;
  productId: number;
  controller: GalleryController;
  observers: MutationObserver[];
  listeners: Array<{ element: HTMLElement; event: string; handler: Function }>;
}

interface GalleryConfig {
  autoDetect: boolean;
  selector: string;
  enableVariationSync: boolean;
}

class GalleryRuntimeCoordinator {
  private instances: Map<string, GalleryInstance> = new Map();
  private mutationObserver: MutationObserver | null = null;
  private isHydrated = false;

  /**
   * Initialize the runtime coordinator
   *
   * @param config Gallery configuration
   */
  public hydrate(config: GalleryConfig): void {
    if (this.isHydrated) return;

    this.isHydrated = true;

    // Initialize existing galleries on page
    this.initializeExistingGalleries(config);

    // Enable auto-detection for AJAX content
    if (config.autoDetect) {
      this.watchForNewGalleries(config);
    }
  }

  /**
   * Initialize all galleries currently in the DOM
   *
   * @param config Gallery configuration
   */
  private initializeExistingGalleries(config: GalleryConfig): void {
    const galleries = document.querySelectorAll(config.selector);

    galleries.forEach((element) => {
      if (!(element instanceof HTMLElement)) return;

      const productId = element.dataset.productId;
      if (!productId || this.instances.has(productId)) return;

      this.createInstance(element, parseInt(productId), config);
    });
  }

  /**
   * Watch for new galleries injected via AJAX
   *
   * Uses MutationObserver to detect new .wc-gallery elements.
   * Only watches for new nodes to avoid expensive rescans.
   *
   * @param config Gallery configuration
   */
  private watchForNewGalleries(config: GalleryConfig): void {
    const callback = (mutations: MutationRecord[]) => {
      mutations.forEach((mutation) => {
        // Only process added nodes
        mutation.addedNodes.forEach((node) => {
          if (!(node instanceof HTMLElement)) return;

          // Check if the node itself is a gallery
          if (node.matches(config.selector)) {
            const productId = node.dataset.productId;
            if (productId && !this.instances.has(productId)) {
              this.createInstance(node, parseInt(productId), config);
            }
          }

          // Check for galleries within the node
          const galleries = node.querySelectorAll(config.selector);
          galleries.forEach((gallery) => {
            if (!(gallery instanceof HTMLElement)) return;
            const productId = gallery.dataset.productId;
            if (productId && !this.instances.has(productId)) {
              this.createInstance(gallery, parseInt(productId), config);
            }
          });
        });
      });
    };

    this.mutationObserver = new MutationObserver(callback);
    this.mutationObserver.observe(document.body, {
      childList: true,
      subtree: true,
    });
  }

  /**
   * Create a new gallery instance
   *
   * @param element Gallery DOM element
   * @param productId Product ID
   * @param config Gallery configuration
   */
  private createInstance(
    element: HTMLElement,
    productId: number,
    config: GalleryConfig
  ): void {
    const controller = new GalleryController(element, productId, config);
    const key = `gallery-${productId}`;

    const instance: GalleryInstance = {
      element,
      productId,
      controller,
      observers: [],
      listeners: [],
    };

    this.instances.set(key, instance);

    // Initialize controller
    controller.initialize();
  }

  /**
   * Cleanup and destroy a gallery instance
   *
   * @param productId Product ID
   */
  public destroyInstance(productId: number): void {
    const key = `gallery-${productId}`;
    const instance = this.instances.get(key);

    if (!instance) return;

    // Cleanup controller
    instance.controller.destroy();

    // Remove all observers
    instance.observers.forEach((obs) => obs.disconnect());

    // Remove all listeners
    instance.listeners.forEach(({ element, event, handler }) => {
      element.removeEventListener(event, handler as EventListener);
    });

    // Clear references
    instance.observers = [];
    instance.listeners = [];

    // Remove from map
    this.instances.delete(key);
  }

  /**
   * Cleanup all instances on page unload
   *
   * @return void
   */
  public destroy(): void {
    // Destroy all instances
    this.instances.forEach((_, key) => {
      const productId = parseInt(key.split('-')[1]);
      this.destroyInstance(productId);
    });

    // Stop watching for new galleries
    if (this.mutationObserver) {
      this.mutationObserver.disconnect();
      this.mutationObserver = null;
    }

    this.isHydrated = false;
  }
}

/**
 * Gallery Controller
 *
 * Manages a single gallery instance.
 * Handles image switching, thumbnail interaction, and variation sync.
 * Ensures deterministic cleanup of all resources.
 */
class GalleryController {
  private element: HTMLElement;
  private productId: number;
  private config: GalleryConfig;
  private currentImageId: number | null = null;
  private imageMap: Map<string, string> = new Map();
  private listeners: Array<{ element: HTMLElement; event: string; handler: Function }> = [];

  constructor(element: HTMLElement, productId: number, config: GalleryConfig) {
    this.element = element;
    this.productId = productId;
    this.config = config;
  }

  /**
   * Initialize gallery controller
   *
   * @return void
   */
  public initialize(): void {
    this.bindThumbnailEvents();
    this.setupVariationSync();
  }

  /**
   * Bind thumbnail interaction handlers
   *
   * @return void
   */
  private bindThumbnailEvents(): void {
    const thumbnails = this.element.querySelectorAll('[data-image-id]');

    thumbnails.forEach((thumbnail) => {
      if (!(thumbnail instanceof HTMLElement)) return;

      const handler = (e: Event) => this.handleThumbnailClick(e);
      thumbnail.addEventListener('click', handler);

      this.listeners.push({ element: thumbnail, event: 'click', handler });
    });
  }

  /**
   * Handle thumbnail click
   *
   * @param event Click event
   */
  private handleThumbnailClick(event: Event): void {
    const thumbnail = event.currentTarget as HTMLElement;
    const imageId = thumbnail.dataset.imageId;

    if (!imageId) return;

    this.switchToImage(parseInt(imageId));
  }

  /**
   * Switch to a different image
   *
   * @param imageId Image ID to switch to
   */
  private switchToImage(imageId: number): void {
    if (this.currentImageId === imageId) return;

    const imageElement = this.element.querySelector(
      '[data-image-id="' + imageId + '"]'
    ) as HTMLImageElement | null;

    if (!imageElement) return;

    // Update main image
    const mainImage = this.element.querySelector('.wc-gallery__image') as HTMLImageElement | null;
    if (mainImage) {
      mainImage.src = imageElement.src;
      mainImage.alt = imageElement.alt;
      mainImage.dataset.imageId = imageId.toString();
    }

    // Update active states
    this.element.querySelectorAll('[data-image-id]').forEach((thumb) => {
      if (!(thumb instanceof HTMLElement)) return;
      thumb.classList.toggle('is-active', thumb.dataset.imageId === imageId.toString());
      thumb.setAttribute('aria-selected', thumb.dataset.imageId === imageId.toString() ? 'true' : 'false');
    });

    this.currentImageId = imageId;
  }

  /**
   * Setup variation synchronization
   *
   * Listens for variation changes and updates gallery images accordingly.
   *
   * @return void
   */
  private setupVariationSync(): void {
    if (!this.config.enableVariationSync) return;

    // Listen for WooCommerce variation change
    const handler = (e: Event) => this.handleVariationChange(e);
    document.addEventListener('found_variation', handler);

    this.listeners.push({ element: document, event: 'found_variation', handler });
  }

  /**
   * Handle variation change event
   *
   * @param event Variation change event
   */
  private handleVariationChange(event: Event): void {
    // This would be populated from variation data
    // Implementation depends on how variation image mappings are provided
  }

  /**
   * Destroy controller and cleanup all resources
   *
   * @return void
   */
  public destroy(): void {
    // Remove all event listeners
    this.listeners.forEach(({ element, event, handler }) => {
      element.removeEventListener(event, handler as EventListener);
    });

    this.listeners = [];
    this.imageMap.clear();
    this.currentImageId = null;
  }
}

// Export singleton instance
const coordinator = new GalleryRuntimeCoordinator();

// Expose to window for initialization
if (typeof window !== 'undefined') {
  (window as any).WCGallery = {
    hydrate: (config: GalleryConfig) => coordinator.hydrate(config),
    destroy: () => coordinator.destroy(),
  };
}

export { GalleryRuntimeCoordinator, GalleryController };
