export interface SiteSettings {
    name: string;
    tagline: string;
    description: string;
    primary_color: string;
    accent_color: string;
    logo_url: string | null;
    footer_text: string;
    address: string;
    phone: string;
    email: string;
    facebook: string;
    youtube: string;
    chat_enabled: boolean;
    chat_title: string;
}

export interface MenuItem {
    id: number;
    title: string;
    url: string;
    type: 'custom' | 'category' | 'post';
    children: MenuItem[];
}

export interface CategorySummary {
    id: number;
    name: string;
    slug: string;
    color: string | null;
    url: string;
    description?: string | null;
    posts_count?: number;
}

export interface TagSummary {
    id: number;
    locale?: 'lo' | 'en' | 'zh' | 'vi';
    name: string;
    slug: string;
    url: string;
    description?: string | null;
    posts_count?: number;
}

export interface PostSummary {
    id: number;
    locale?: 'lo' | 'en' | 'zh' | 'vi';
    title: string;
    slug: string;
    excerpt: string | null;
    views: number;
    is_featured: boolean;
    published_at: string | null;
    published_label: string | null;
    image_url: string | null;
    url: string;
    category: CategorySummary | null;
}

export interface PostAttachment {
    id: number;
    media_id?: number | null;
    name: string;
    file_name: string;
    mime_type: string | null;
    size: number;
    url: string;
}

export interface PostImage {
    id: number;
    media_id?: number | null;
    url: string;
    caption: string | null;
    sort_order: number;
}

export interface PostDetail extends PostSummary {
    body: string | null;
    status: 'draft' | 'published';
    updated_label: string | null;
    author: string | null;
    tags: TagSummary[];
    attachments: PostAttachment[];
    images: PostImage[];
    breadcrumbs: Array<{
        name: string;
        slug: string;
        url: string;
    }>;
}

export interface PublicWidget {
    id: number;
    title: string;
    type:
        | 'html'
        | 'latest_posts'
        | 'category_posts'
        | 'post'
        | 'image'
        | 'categories'
        | 'tags';
    content: string | null;
    settings: {
        limit?: number;
        category_id?: number | null;
        post_id?: number | null;
        media_id?: number | null;
        link_url?: string | null;
        caption?: string | null;
        [key: string]: unknown;
    };
    category?: {
        id: number;
        name: string;
        color: string | null;
        url: string;
    } | null;
    post?: PostSummary | null;
    image?: {
        url: string;
        alt: string;
        link_url?: string | null;
        caption?: string | null;
    } | null;
    posts?: PostSummary[];
    categories?: CategorySummary[];
    tags?: TagSummary[];
}

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
    prev_page_url: string | null;
    next_page_url: string | null;
}

export interface CategoryTreeOption {
    id: number;
    name: string;
    depth: number;
}
