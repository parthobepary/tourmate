import { router, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';

// The state the top bar, the bottom bar and the menu share. It lives
// outside the function, so every part of the shell reads the same one.
const menuOpen = ref(false);
const unreadNotifications = ref(0);

// A page change closes the menu, however the change came about.
router.on('navigate', () => {
    menuOpen.value = false;
});

/**
 * The shared state of the app's shell.
 */
export function useShell() {
    return { menuOpen, unreadNotifications };
}

/**
 * The sections of the app, in one list, so the side bar and the menu
 * cannot drift apart.
 *
 * `tile` is the colour behind the icon.
 *
 * @param {object|null} user
 */
export function shellSections(user) {
    const sections = [
        { key: 'dashboard', label: 'Dashboard', icon: 'dashboard', route: 'dashboard', match: ['dashboard'], tile: 'bg-brand-600' },
        { key: 'feed', label: 'Feed', icon: 'home', route: 'posts.index', match: ['posts.*'], tile: 'bg-sky-500' },
        { key: 'trips', label: 'Trips', icon: 'trips', route: 'tours.index', match: ['tours.*'], tile: 'bg-emerald-500' },
        { key: 'travellers', label: 'Travellers', icon: 'people', route: 'partners.index', match: ['partners.*'], tile: 'bg-indigo-500' },
        { key: 'chat', label: 'Chat', icon: 'chat', route: 'chat.index', match: ['chat.*'], tile: 'bg-violet-500' },
        { key: 'guides', label: 'Guides', icon: 'guide', route: 'guides.index', match: ['guides.*'], tile: 'bg-amber-500' },
        { key: 'stay', label: 'Stay', icon: 'stay', route: 'accommodations.index', match: ['accommodations.*'], tile: 'bg-pink-500' },
        { key: 'buses', label: 'Buses', icon: 'bus', route: 'buses.index', match: ['buses.*'], tile: 'bg-teal-500' },
        { key: 'places', label: 'Places', icon: 'place', route: 'places.index', match: ['places.index', 'places.show'], tile: 'bg-rose-500' },
        { key: 'destinations', label: 'Destinations', icon: 'globe', route: 'destinations.index', match: ['destinations.*'], tile: 'bg-emerald-600' },
        { key: 'blog', label: 'Blog', icon: 'book', route: 'blog.index', match: ['blog.*'], tile: 'bg-sky-600' },
        { key: 'shop', label: 'Shop', icon: 'cart', route: 'shop.index', match: ['shop.*'], tile: 'bg-pink-600' },
        { key: 'saved', label: 'Saved places', icon: 'saved', route: 'places.saved.list', match: ['places.saved.list'], tile: 'bg-violet-600' },
        { key: 'emergency', label: 'Emergency numbers', icon: 'emergency', route: 'emergency.index', match: ['emergency.*'], tile: 'bg-danger-600' },
    ];

    // The subscription page only exists while paid plans are switched on.
    if (usePage().props.subscriptionsEnabled) {
        sections.push({ key: 'subscription', label: 'Subscription', icon: 'star', route: 'billing.subscription', match: ['billing.*', 'pricing.*'], tile: 'bg-amber-600' });
    }

    if (['moderator', 'admin'].includes(user?.role)) {
        sections.push({ key: 'moderation', label: 'Moderation', icon: 'shield', route: 'moderation.reports', match: ['moderation.*'], tile: 'bg-ink-muted' });
    }

    return sections;
}

/**
 * What a person adds to Pothik and pays for, under the sections in the
 * menu.
 */
export const contributionLinks = [
    { label: 'My places', icon: 'place', route: 'destinations.mine' },
    { label: 'Add a place', icon: 'plus', route: 'destinations.create' },
    { label: 'Add a guide', icon: 'guide', route: 'guides.owner.index' },
    { label: 'Add a hotel', icon: 'stay', route: 'accommodations.provider.create' },
    { label: 'My orders', icon: 'cart', route: 'shop.orders' },
    { label: 'My wallet', icon: 'wallet', route: 'wallet.index' },
    { label: 'Submit an ad', icon: 'megaphone', route: 'promotions.index' },
];

/**
 * Whether a section is the one that is open.
 */
export function isCurrent(section) {
    return section.match.some((name) => route().current(name));
}
