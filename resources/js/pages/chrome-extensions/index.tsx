import CustomImage from '@/components/custom-image';
import DebuggerSrc from '@/images/images/Debugger-Preview.png';
import NewTabSrc from '@/images/images/NewTab-Extension-Preview.png';
import PublicLayout from '@/layouts/public-layout';
import { Link } from '@inertiajs/react';

export default function ChromeExtension() {
    return (
        <PublicLayout title="Chrome-Extensions" showTitle={true}>
            <div className="grid grid-cols-2 gap-12">
                <div className="flex flex-col gap-3 items-center justify-between">
                    <h3 className="mb-5 text-2xl">New Tab Extension</h3>
                    <CustomImage src={NewTabSrc} alt="WebDev HQ New Tab Extension" />
                    <p>A new tab extension for WebDev HQ that enhances your browsing experience.</p>
					<Link href="/chrome-extensions/new-tab-extension" className="bg-primary rounded-sm text-white px-3 py-2 shadow">Learn More</Link>
                </div>

                <div className="flex flex-col gap-3 items-center justify-between">
                    <h3 className="mb-5 text-2xl">Debugger Extension</h3>
                    <CustomImage src={DebuggerSrc} alt="WebDev HQ Debugger Extension" />
                    <p>A debugger extension for WebDev HQ that helps you identify and fix issues in your web projects.</p>
					<Link href="/chrome-extensions/debugger-extension" className="bg-primary rounded-sm text-white px-3 py-2 shadow">Learn More</Link>
                </div>
            </div>
        </PublicLayout>
    );
}
