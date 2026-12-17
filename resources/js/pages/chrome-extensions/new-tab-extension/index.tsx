import PublicLayout from '@/layouts/public-layout';
import CustomImage from '@/components/custom-image';

export default function NewTabExtensionPage(){
	return (
		<PublicLayout>
			<div className="bg-white">
				<h2>New Tab Extension</h2>
				<CustomImage src="/images/new-tab-extension.png" alt="New Tab Extension" />
				<p>This is the New Tab Extension for WebDev HQ.</p>
				<ul>
					<li>Choose between different search engines.</li>
					<li>Select daily random images.</li>
					<li>Quick access to WebDev HQ resources.</li>
				</ul>
			</div>
		</PublicLayout>
	)
}