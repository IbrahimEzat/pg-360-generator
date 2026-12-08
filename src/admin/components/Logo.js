/**
 * The 360° Generator logo tile (cube on a turntable orbit).
 *
 * Kept in step with .wordpress-org/icon.svg, minus the 360° wordmark.
 *
 * @param {Object} props      Component props.
 * @param {number} props.size Rendered width and height in pixels.
 */
export default function Logo( { size = 40 } ) {
	return (
		<svg
			className="pg360-logo"
			xmlns="http://www.w3.org/2000/svg"
			viewBox="0 0 256 256"
			width={ size }
			height={ size }
			aria-hidden="true"
			focusable="false"
		>
			<defs>
				<linearGradient id="pg360-logo-bg" x1="0" y1="0" x2="1" y2="1">
					<stop offset="0" stopColor="#312e81" />
					<stop offset="0.55" stopColor="#1e1b4b" />
					<stop offset="1" stopColor="#0f172a" />
				</linearGradient>
				<radialGradient id="pg360-logo-glow" cx="0.5" cy="0.45" r="0.5">
					<stop offset="0" stopColor="#818cf8" stopOpacity="0.55" />
					<stop offset="1" stopColor="#818cf8" stopOpacity="0" />
				</radialGradient>
				<linearGradient
					id="pg360-logo-ring"
					x1="0"
					y1="0"
					x2="1"
					y2="0"
				>
					<stop offset="0" stopColor="#ff5f3a" />
					<stop offset="1" stopColor="#ffc14d" />
				</linearGradient>
				<linearGradient id="pg360-logo-top" x1="0" y1="0" x2="1" y2="1">
					<stop offset="0" stopColor="#eef2ff" />
					<stop offset="1" stopColor="#a5b4fc" />
				</linearGradient>
				<linearGradient
					id="pg360-logo-left"
					x1="0"
					y1="0"
					x2="0"
					y2="1"
				>
					<stop offset="0" stopColor="#818cf8" />
					<stop offset="1" stopColor="#6366f1" />
				</linearGradient>
				<linearGradient
					id="pg360-logo-right"
					x1="0"
					y1="0"
					x2="0"
					y2="1"
				>
					<stop offset="0" stopColor="#4f46e5" />
					<stop offset="1" stopColor="#3730a3" />
				</linearGradient>
			</defs>
			<rect width="256" height="256" rx="56" fill="url(#pg360-logo-bg)" />
			<rect
				x="1"
				y="1"
				width="254"
				height="254"
				rx="55"
				fill="none"
				stroke="#ffffff"
				strokeOpacity="0.08"
				strokeWidth="2"
			/>
			<ellipse
				cx="128"
				cy="112"
				rx="112"
				ry="96"
				fill="url(#pg360-logo-glow)"
			/>
			<ellipse
				cx="128"
				cy="150"
				rx="70"
				ry="13"
				fill="#0b1026"
				opacity="0.55"
			/>
			<path
				d="M30 146 A98 31 0 0 1 226 146"
				fill="none"
				stroke="url(#pg360-logo-ring)"
				strokeWidth="9"
				strokeLinecap="round"
				opacity="0.35"
			/>
			<g stroke="#1e1b4b" strokeWidth="2.5" strokeLinejoin="round">
				<path
					d="M74 76 L128 106 L128 168 L74 138 Z"
					fill="url(#pg360-logo-left)"
				/>
				<path
					d="M128 106 L182 76 L182 138 L128 168 Z"
					fill="url(#pg360-logo-right)"
				/>
				<path
					d="M128 46 L182 76 L128 106 L74 76 Z"
					fill="url(#pg360-logo-top)"
				/>
			</g>
			<path
				d="M128 106 L128 168"
				stroke="#c7d2fe"
				strokeOpacity="0.35"
				strokeWidth="2"
			/>
			<path
				d="M226 146 A98 31 0 0 1 43.13 161.5"
				fill="none"
				stroke="url(#pg360-logo-ring)"
				strokeWidth="10"
				strokeLinecap="round"
			/>
			<path
				d="M25.59 151.89 L50.17 152.81 L39.6 172.11 Z"
				fill="#ff5f3a"
				stroke="#ff5f3a"
				strokeWidth="3"
				strokeLinejoin="round"
			/>
		</svg>
	);
}
