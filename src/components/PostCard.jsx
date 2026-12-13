import React, { memo, useState } from 'react';
import { classNames, isModifiedClick, t } from '../utils/helpers';

/** A real link in both modes, so new-tab clicks and crawlers still reach the post. */
const Trigger = ({ post, config, onOpen, ...props }) => {
	const popup = config.action === 'popup';
	const handleClick = (event) => {
		if (!isModifiedClick(event)) {
			event.preventDefault();
			onOpen(post);
		}
	};
	return <a href={post.url} onClick={popup ? handleClick : undefined} aria-haspopup={popup ? 'dialog' : undefined} {...props} />;
};

const Terms = ({ terms }) =>
	terms?.length ? (
		<div className="dpd-card__terms">
			{terms.map((term) =>
				term.url ? (
					<a key={term.id} className="dpd-card__term" href={term.url}>
						{term.name}
					</a>
				) : (
					<span key={term.id} className="dpd-card__term">
						{term.name}
					</span>
				)
			)}
		</div>
	) : null;

const Meta = ({ post }) =>
	post.date || post.modified || post.author ? (
		<div className="dpd-card__meta">
			{post.author && (
				<span>
					{t('by')} {post.author}
				</span>
			)}
			{post.date && <time dateTime={post.date.iso}>{post.date.label}</time>}
			{post.modified && (
				<time dateTime={post.modified.iso}>
					{t('updated')} {post.modified.label}
				</time>
			)}
		</div>
	) : null;

/** Decorative, so it is hidden from screen readers. */
const Placeholder = ({ url }) => {
	const [failed, setFailed] = useState(false);

	return (
		<div className="dpd-card__media is-placeholder" aria-hidden="true">
			{url && !failed ? (
				<img src={url} alt="" loading="lazy" decoding="async" draggable="false" onError={() => setFailed(true)} />
			) : (
				<svg viewBox="0 0 24 24">
					<rect x="3" y="4" width="18" height="16" rx="2.5" />
					<circle cx="8.5" cy="9.5" r="1.75" />
					<path d="M3.5 17.5l5-4.5 3.5 3 4-4.5 4.5 5" />
				</svg>
			)}
		</div>
	);
};

/** Shows the featured image, or the placeholder when it is missing or cannot be loaded. */
const Media = ({ image, placeholder }) => {
	const [failed, setFailed] = useState(false);

	if (!image || failed) {
		return placeholder?.enabled ? <Placeholder url={placeholder.url} /> : null;
	}
	return (
		<div className="dpd-card__media">
			<img
				src={image.src}
				srcSet={image.srcset || undefined}
				sizes={image.srcset ? '(max-width: 767px) 100vw, 50vw' : undefined}
				width={image.width}
				height={image.height}
				alt={image.alt}
				loading="lazy"
				decoding="async"
				draggable="false"
				onError={() => setFailed(true)}
			/>
		</div>
	);
};

const PostCard = ({ post, config, onOpen }) => {
	const Title = config.titleTag;

	return (
		<article className={classNames('dpd-card', config.clickable && 'is-clickable')}>
			<Media image={post.image} placeholder={config.placeholder} />
			<div className="dpd-card__body">
				<Terms terms={post.categories} />
				{config.elements.includes('title') && post.title && <Title className="dpd-card__title">{post.title}</Title>}
				<Meta post={post} />
				{post.excerpt && <p className="dpd-card__excerpt">{post.excerpt}</p>}
				{post.content && <p className="dpd-card__content">{post.content}</p>}
				{post.fields?.length > 0 && (
					<dl className="dpd-card__fields">
						{post.fields.map((field) => (
							<div key={field.key}>
								{field.label && <dt>{field.label}</dt>}
								<dd>{field.value}</dd>
							</div>
						))}
					</dl>
				)}
				<Terms terms={post.tags} />
				{config.button && (
					<Trigger
						post={post}
						config={config}
						onOpen={onOpen}
						className="dpd-card__button"
						aria-label={`${config.button}: ${post.title}`}
					>
						{config.button}
					</Trigger>
				)}
			</div>
			{config.clickable && (
				<Trigger
					post={post}
					config={config}
					onOpen={onOpen}
					className="dpd-card__hit"
					aria-label={post.title || post.url}
					draggable="false"
				/>
			)}
		</article>
	);
};

export default memo(PostCard);
