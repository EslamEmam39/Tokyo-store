export type StoreSettings = {
    name: string;
    tagline: string;
    announcements: { id: number; text: string; icon: string | null; url: string | null; copy_code: string | null }[];
    footer_description: string;
    logo_url: string | null;
    favicon_url: string | null;
    email: string | null;
    phone: string | null;
    whatsapp: string | null;
    social_links: { platform: string; url: string }[];
};
