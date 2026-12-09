/**
 * Admin navigation (Metronic demo1 sidebar structure: headings, single links, accordion groups).
 * `permission` only controls visibility — every action is authorized on the server.
 */
export interface MenuLink {
    label: string;
    route: string;
    match: string;
    permission: string;
    params?: Record<string, string>;
    /** Leaves the admin SPA with a full page load (another area with its own CSS bundle, e.g. the POS). */
    external?: boolean;
}

export interface MenuItem extends Partial<MenuLink> {
    label: string;
    icon: string;
    children?: MenuLink[];
    /** Key of a count in the `admin_badges` shared prop, shown next to the label. */
    badge?: 'pending_orders' | 'pending_traders';
}

export interface MenuSection {
    heading?: string;
    items: MenuItem[];
}

/** The current page is this link (route pattern + its params, e.g. one settings group among several). */
export const isMenuLinkActive = (link: Pick<MenuLink, 'match' | 'params'>): boolean =>
    route().current(link.match) && (!link.params || Object.entries(link.params).every(([k, v]) => route().params[k] === v));

/** A settings page as a direct sidebar link (each settings group sits in the section it belongs to). */
const settingsLink = (group: string, label: string, icon: string): MenuItem => ({
    label,
    icon,
    route: 'admin.settings.edit',
    params: { group },
    match: 'admin.settings.edit',
    permission: `settings.${group}`,
});

/**
 * Settings groups per sidebar section: the settings page only offers the tabs of the section it was opened from,
 * so the online-store screens and the back-office ones never mix.
 */
export const settingsSections: Record<string, string[]> = {
    online_store: ['home', 'store', 'contact', 'seo'],
    system: ['general', 'invoice', 'mail'],
};

/** Clear, task-named labels for the settings groups (sidebar + settings tabs). */
export const settingsLabels: Record<string, string> = {
    home: 'admin.nav_home_slider',
    store: 'admin.nav_store_settings',
    contact: 'admin.nav_contact',
    seo: 'admin.nav_seo',
    general: 'admin.nav_identity',
    invoice: 'admin.invoice',
    mail: 'admin.mail',
};

/**
 * Order follows the daily work: sell → people → catalog → the online store's look and rules → back office.
 * (Owner-approved structure, 2026-12-09.)
 */
export const adminMenu: MenuSection[] = [
    {
        items: [
            { label: 'admin.dashboard', icon: 'element-11', route: 'admin.dashboard', match: 'admin.dashboard', permission: 'admin.access' },
            { label: 'analytics.title', icon: 'chart-simple', route: 'admin.analytics.index', match: 'admin.analytics.*', permission: 'analytics.view' },
        ],
    },
    {
        heading: 'admin.sales',
        items: [
            { label: 'admin.orders', icon: 'handcart', route: 'admin.orders.index', match: 'admin.orders.*', permission: 'orders.view', badge: 'pending_orders' },
            { label: 'admin.pos', icon: 'tablet', route: 'pos.index', match: 'pos.*', permission: 'pos.access', external: true },
        ],
    },
    {
        heading: 'admin.nav_people',
        items: [
            { label: 'admin.customers', icon: 'profile-circle', route: 'admin.customers.index', match: 'admin.customers.*', permission: 'customers.view' },
            {
                label: 'traders.title',
                icon: 'briefcase',
                badge: 'pending_traders',
                children: [
                    { label: 'traders.list', route: 'admin.traders.index', match: 'admin.traders.*', permission: 'traders.view' },
                    { label: 'traders.tiers', route: 'admin.price-tiers.index', match: 'admin.price-tiers.*', permission: 'price_tiers.view' },
                ],
            },
            { label: 'admin.companies', icon: 'office-bag', route: 'admin.companies.index', match: 'admin.companies.*', permission: 'companies.view' },
        ],
    },
    {
        heading: 'admin.catalog',
        items: [
            {
                label: 'admin.products',
                icon: 'basket',
                children: [
                    { label: 'admin.all_products', route: 'admin.products.index', match: 'admin.products.index', permission: 'products.view' },
                    { label: 'admin.new_product', route: 'admin.products.create', match: 'admin.products.create', permission: 'products.create' },
                ],
            },
            { label: 'admin.categories', icon: 'category', route: 'admin.categories.index', match: 'admin.categories.*', permission: 'categories.view' },
            { label: 'admin.attributes', icon: 'setting-4', route: 'admin.attributes.index', match: 'admin.attributes.*', permission: 'attributes.view' },
            { label: 'admin.brands', icon: 'award', route: 'admin.brands.index', match: 'admin.brands.*', permission: 'brands.view' },
        ],
    },
    {
        heading: 'admin.online_store',
        items: [
            settingsLink('home', settingsLabels.home, 'picture'),
            settingsLink('store', settingsLabels.store, 'shop'),
            { label: 'admin.nav_shipping', icon: 'delivery', route: 'admin.shipping-methods.index', match: 'admin.shipping-methods.*', permission: 'shipping.view' },
            { label: 'currencies.title', icon: 'dollar', route: 'admin.currencies.index', match: 'admin.currencies.*', permission: 'currencies.view' },
            settingsLink('contact', settingsLabels.contact, 'geolocation'),
            settingsLink('seo', settingsLabels.seo, 'magnifier'),
        ],
    },
    {
        heading: 'admin.nav_system',
        items: [
            settingsLink('general', settingsLabels.general, 'brush'),
            settingsLink('invoice', settingsLabels.invoice, 'bill'),
            settingsLink('mail', settingsLabels.mail, 'sms'),
            {
                label: 'admin.staff',
                icon: 'people',
                children: [
                    { label: 'admin.users', route: 'admin.users.index', match: 'admin.users.*', permission: 'users.view' },
                    { label: 'admin.roles', route: 'admin.roles.index', match: 'admin.roles.*', permission: 'roles.view' },
                ],
            },
            { label: 'admin.activity_log', icon: 'time', route: 'admin.activity.index', match: 'admin.activity.*', permission: 'activity.view' },
        ],
    },
];
