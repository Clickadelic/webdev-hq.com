import CustomImage from '@/components/custom-image';
import DebuggerSrc from '@/images/images/Debugger-Preview.png';
import NewTabSrc from '@/images/images/NewTab-Extension-Preview.png';
import PublicLayout from '@/layouts/public-layout';
export default function ChromeExtension() {
    return (
        <PublicLayout title="Chrome-Extensions" showTitle={true}>
            <div className="grid grid-cols-2 gap-12">
                <div className="flex grid-cols-1 flex-col items-center justify-between">
                    <h3 className="mb-5 text-lg">New Tab Extension</h3>
                    <CustomImage src={NewTabSrc} alt="WebDev HQ New Tab Extension" />
                    <p>A new tab extension for WebDev HQ that enhances your browsing experience.</p>
                </div>

                <div className="flex grid-cols-1 flex-col items-center justify-between">
                    <h3 className="mb-5 text-lg">Debugger Extension</h3>
                    <CustomImage src={DebuggerSrc} alt="WebDev HQ Debugger Extension" />
                    <p>A debugger extension for WebDev HQ that helps you identify and fix issues in your web projects.</p>
                </div>
            </div>
        </PublicLayout>
    );
}
