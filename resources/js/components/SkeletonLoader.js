class SkeletonLoader {
    static create(type = 'default') {
        const skeletons = {
            table: `
                <div class="animate-pulse space-y-3">
                    <div class="h-4 bg-surface-lighter rounded w-3/4"></div>
                    <div class="h-4 bg-surface-lighter rounded w-1/2"></div>
                    <div class="h-4 bg-surface-lighter rounded w-5/6"></div>
                </div>
            `,
            card: `
                <div class="animate-pulse">
                    <div class="h-6 bg-surface-lighter rounded w-1/3 mb-4"></div>
                    <div class="h-4 bg-surface-lighter rounded w-full mb-2"></div>
                    <div class="h-4 bg-surface-lighter rounded w-2/3"></div>
                </div>
            `,
            list: `
                <div class="animate-pulse space-y-2">
                    <div class="h-12 bg-surface-lighter rounded"></div>
                    <div class="h-12 bg-surface-lighter rounded"></div>
                    <div class="h-12 bg-surface-lighter rounded"></div>
                </div>
            `,
            default: `
                <div class="animate-pulse">
                    <div class="h-4 bg-surface-lighter rounded w-full"></div>
                </div>
            `
        };

        const div = document.createElement('div');
        div.className = 'skeleton-loader';
        div.innerHTML = skeletons[type] || skeletons.default;
        return div;
    }

    static show(container, type = 'default') {
        if (typeof container === 'string') {
            container = document.querySelector(container);
        }
        if (!container) return null;

        const skeleton = this.create(type);
        container.innerHTML = '';
        container.appendChild(skeleton);
        return skeleton;
    }

    static hide(container) {
        if (typeof container === 'string') {
            container = document.querySelector(container);
        }
        if (container) {
            const skeleton = container.querySelector('.skeleton-loader');
            if (skeleton) {
                skeleton.remove();
            }
        }
    }
}

window.SkeletonLoader = SkeletonLoader;
