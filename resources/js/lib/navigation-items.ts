import { Blocks, House, Link as LinkIcon, Pen as PenIcon, Send } from 'lucide-react';

export interface NavigationItemProps {
    href: string;
    label: string;
    icon: React.ComponentType<any>;
}


export const navigationItems: NavigationItemProps[] = [
    { href: '/', label: 'Home', icon: House },
    { href: '/hyperlinks', label: 'Hyperlinks', icon: LinkIcon },
    { href: '/posts', label: 'Posts', icon: PenIcon },
    { href: '/chrome-extensions', label: 'Chrome Extensions', icon: Blocks },
    { href: '/contact', label: 'Contact', icon: Send },
];
