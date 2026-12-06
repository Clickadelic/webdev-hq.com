import { cn } from '@/lib/utils';

interface CustomImageProps {
    src: string;
    alt: string;
    className?: string;
}

export default function CustomImage({ src, alt, className }: CustomImageProps) {
    return (
        <div className="rounded bg-white/30 p-1 backdrop-blur dark:bg-neutral-900/30">
            <div className="overflow-hidden rounded bg-white dark:bg-neutral-900">
                <img src={src} alt={alt} className={cn(className)} />
            </div>
        </div>
    );
}
