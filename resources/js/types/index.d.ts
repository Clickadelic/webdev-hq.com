import { InertiaLinkProps } from '@inertiajs/react';
import { LucideIcon } from 'lucide-react';

export interface Paginator<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    path: string;
    prev_page_url: string | null;
    next_page_url: string | null;
}

export interface Auth {
    user: User;
    isAdmin: boolean;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavGroup {
    title: string;
    items: NavItem[];
}

export interface NavItem {
    title: string;
    href?: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon | null;
    isActive?: boolean;
    items?: NavItem[];
}

export interface SharedData {
    name: string;
    auth: Auth;
    sidebarOpen: boolean;
    unsplashAuthScreenCollectionId: string | null;
    categories: Category[];
    tags: Tag[];
    availableTeams: Pick<Team, 'id' | 'name'>[];
    [key: string]: unknown;
}

export interface User {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown; // This allows for additional properties...
}

export interface Team {
    id: number;
    name: string;
    slug: string;
    image_url: string | null;
    can_manage?: boolean;
    members_count?: number;
    members?: TeamMember[];
}

export interface TeamMember {
    id: string;
    name: string;
    email: string;
    is_owner: boolean;
}

export interface AdminUser {
    id: string;
    name: string;
    email: string;
    email_verified_at: string | null;
    teams_count: number;
    owned_teams_count: number;
    posts_count: number;
    is_platform_admin: boolean;
    is_current_user: boolean;
    can_delete: boolean;
}

export interface AdminTeam {
    id: number;
    name: string;
    slug: string;
    owner: {
        id: string;
        name: string;
        email: string;
    };
    members_count: number;
}

export interface App {
    id: string;
    title: string;
    url: string;
    favicon_url: string | null;
    target: '_self' | '_blank';
    position: number;
    created_by: number | null;
    created_at: string | null;
    updated_at: string | null;
}

export interface Tag {
    id: number;
    name: string;
    slug: string;
    hyperlinks_count?: number;
    created_at: string;
    updated_at: string;
}

export interface Hyperlink {
    id: number;
    title: string;
    url: string;
    favicon_url: string | null;
    description: string;
    category_id: number | null;
    team_id: string | null;
    category?: Category | null;
    tags?: Tag[];
    status: string;
    created_at: string;
    updated_at: string;
}

export interface Category {
    id: string;
    name: string;
    slug: string;
    hyperlinks_count?: number;
    created_at: string;
    updated_at: string;
}

export type Status = 'draft' | 'published' | 'archived';

export interface Post {
    id: string;
    title: string;
    subline?: string | null;
    slug: string;
    description?: string | null;
    content: string;
    featured_image?: string | null;

    // Status & Meta
    status: Status;
    published_at?: string | null;
    meta_title?: string | null;
    meta_description?: string | null;

    // Foreign Keys
    category_id?: string | null; // oder number (falls Categories kein UUID nutzt)
    created_by: string;
    team_id?: number | null;
    can_manage?: boolean;

    // Relationen (aus forAppListing() via eager loading)
    category?: Category | null;
    author?: { id: string; name: string } | null;
    team?: { id: number; name: string } | null;
    tags?: Tag[];

    // Timestamps
    created_at: string;
    updated_at: string;
    deleted_at?: string | null;
}
