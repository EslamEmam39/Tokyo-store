export type StorefrontProduct = {
    id: number;
    name: string;
    brand: string;
    category: string;
    price_piasters: number;
    original_price_piasters: number | null;
    image_url: string | null;
    images: { url: string; color_id: number | null }[];
    colors: { id: number; name: string; hex_code: string | null; secondary_hex_code: string | null; image_url: string | null }[];
    variants: { id: number; color_id: number; size: string; stock: number }[];
    slug: string;

};
