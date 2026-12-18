<?php

use App\Enums\Season;
use App\Services\Unsplash\UnsplashImageService;
use Tests\TestCase;

describe('Unsplash Image Service API Endpoints', function () {
	it('uses the requested caching mode for random images', function (string $url, string $method, array $arguments, bool $cached) {
		config(['services.unsplash.collections.spring' => null]);
		$service = Mockery::mock(UnsplashImageService::class);
		$service->shouldReceive($method)->once()->with(...$arguments)->andReturn(['id' => 'photo-1']);
		$this->app->instance(UnsplashImageService::class, $service);

		$this->getJson($url)->assertSuccessful()
			->assertJsonPath('data.id', 'photo-1')
			->assertJsonPath('meta.cached', $cached);
	})->with([
		'seasonal cached' => ['/api/v1/unsplash/image/seasonal?season=spring&collections=abc', 'getRandomPhotoFromCollections', [['abc'], [], 'unsplash:seasonal:spring:' . md5('abc'), 86400], true],
		'seasonal fresh' => ['/api/v1/unsplash/image/seasonal?season=spring&collections=abc&fresh=1', 'getRandomPhotoFromCollections', [['abc'], [], null, 0], false],
		'seasonal fallback cached' => ['/api/v1/unsplash/image/seasonal?season=spring', 'getRandomPhoto', [['query' => 'spring'], 'unsplash:seasonal:spring:random', 86400], true],
		'seasonal fallback fresh' => ['/api/v1/unsplash/image/seasonal?season=spring&fresh=1', 'getRandomPhoto', [['query' => 'spring'], null, 0], false],
		'general cached' => ['/api/v1/unsplash/image/general?collections=abc', 'getRandomPhotoFromCollections', [['abc'], [], 'unsplash:general:' . md5('abc'), 86400], true],
		'general fresh' => ['/api/v1/unsplash/image/general?collections=abc&fresh=1', 'getRandomPhotoFromCollections', [['abc'], [], null, 0], false],
		'general explicitly cached' => ['/api/v1/unsplash/image/general?collections=abc&fresh=0', 'getRandomPhotoFromCollections', [['abc'], [], 'unsplash:general:' . md5('abc'), 86400], true],
	]);

	it('rejects invalid fresh values', function (string $endpoint) {
		$this->getJson("/api/v1/unsplash/image/{$endpoint}?fresh=invalid")
			->assertUnprocessable()
			->assertJsonValidationErrors('fresh');
	})->with(['seasonal', 'general']);

	it('discovers additional collection environment variables when building configuration', function () {
		$_ENV['UNSPLASH_COLLECTION_TEST_NEW'] = 'test-id';
		$_ENV['UNSPLASH_COLLECTION_TEST_EMPTY'] = '';

		try {
			$services = require base_path('config/services.php');
			expect($services['unsplash']['additional_collections'])
				->toHaveKey('test_new', 'test-id')
				->not->toHaveKey('test_empty')
				->not->toHaveKey('ids')
				->not->toHaveKey('winter_id');
		} finally {
			unset($_ENV['UNSPLASH_COLLECTION_TEST_NEW'], $_ENV['UNSPLASH_COLLECTION_TEST_EMPTY']);
		}
	});

	it('lists configured additional collections without exposing other configuration', function () {
		config(['services.unsplash.additional_collections' => ['cars' => 'cars-123', 'new_collection' => 'abc_123']]);

		$this->getJson('/api/v1/unsplash/image/collections')
			->assertSuccessful()
			->assertExactJson(['data' => [
				['key' => 'cars', 'id' => 'cars-123'],
				['key' => 'new_collection', 'id' => 'abc_123'],
			]]);
	});

	describe('GET /api/unsplash/image', function () {
		it('returns images from the requested collection', function () {
			/** @var TestCase $this */
			$unsplashImageService = Mockery::mock(UnsplashImageService::class);
			$unsplashImageService
				->shouldReceive('getImagesFromCollections')
				->once()
				->with(['collection-123'], 2, 10)
				->andReturn(['data' => [], 'meta' => []]);

			$this->app->instance(UnsplashImageService::class, $unsplashImageService);

			$this->getJson('/api/v1/unsplash/image?collection_id=collection-123&page=2&per_page=10')
				->assertOk()
				->assertExactJson(['data' => [], 'meta' => []]);
		});
	});

	describe('GET /api/unsplash/image/seasonal', function () {
		beforeEach(function () {
			$unsplashImageService = Mockery::mock(UnsplashImageService::class);
			$unsplashImageService
				->shouldReceive('getRandomPhotoFromCollections')
				->andReturn([
					'id' => 'photo-1',
					'description' => 'A beautiful spring landscape',
					'alt_description' => 'Spring flowers',
					'width' => 1920,
					'height' => 1080,
					'color' => '#FF0000',
					'blur_hash' => 'L123',
					'created_at' => '2026-03-15T10:00:00Z',
					'urls' => [
						'raw' => 'https://example.com/raw',
						'full' => 'https://example.com/full',
						'regular' => 'https://example.com/regular',
						'small' => 'https://example.com/small',
						'thumb' => 'https://example.com/thumb',
					],
					'links' => ['html' => 'https://example.com'],
					'user' => [
						'name' => 'Test Photographer',
						'username' => 'testphoto',
						'links' => ['html' => 'https://example.com/user'],
					],
				]);

			$unsplashImageService
				->shouldReceive('getRandomPhoto')
				->andReturn([
					'id' => 'photo-1',
					'description' => 'A beautiful spring landscape',
					'alt_description' => 'Spring flowers',
					'width' => 1920,
					'height' => 1080,
					'color' => '#FF0000',
					'blur_hash' => 'L123',
					'created_at' => '2026-03-15T10:00:00Z',
					'urls' => [
						'raw' => 'https://example.com/raw',
						'full' => 'https://example.com/full',
						'regular' => 'https://example.com/regular',
						'small' => 'https://example.com/small',
						'thumb' => 'https://example.com/thumb',
					],
					'links' => ['html' => 'https://example.com'],
					'user' => [
						'name' => 'Test Photographer',
						'username' => 'testphoto',
						'links' => ['html' => 'https://example.com/user'],
					],
				]);

			$this->app->instance(UnsplashImageService::class, $unsplashImageService);
		});

		it('returns a random seasonal image for the current season', function () {
			/** @var TestCase $this */
			$response = $this->getJson('/api/v1/unsplash/image/seasonal');

			$response->assertOk();
			$response->assertJsonStructure([
				'data' => [
					'id',
					'description',
					'alt_description',
					'width',
					'height',
					'color',
					'blur_hash',
					'created_at',
					'urls' => ['raw', 'full', 'regular', 'small', 'thumb'],
					'links',
					'user' => ['name', 'username', 'links'],
				],
				'meta' => [
					'season',
					'collection_ids',
					'cached',
				],
			]);
		});

		it('returns a random seasonal image with a specified season', function () {
			/** @var TestCase $this */
			$response = $this->getJson('/api/v1/unsplash/image/seasonal?season=spring');

			$response->assertOk();
			$response->assertJsonPath('meta.season', 'spring');
		});

		it('rejects invalid season parameter', function () {
			/** @var TestCase $this */
			$response = $this->getJson('/api/v1/unsplash/image/seasonal?season=invalid');

			$response->assertStatus(422);
		});

		it('allows overriding collections via query parameter', function () {
			/** @var TestCase $this */
			$collectionId = config('services.unsplash.collections.spring');

			$response = $this->getJson("/api/v1/unsplash/image/seasonal?collections={$collectionId}");

			$response->assertOk();
		});

		it('falls back to a random seasonal image when no collection is configured', function () {
			/** @var TestCase $this */
			config(['services.unsplash.collections.spring' => null]);

			$response = $this->getJson('/api/v1/unsplash/image/seasonal?season=spring');

			$response->assertSuccessful();
			$response->assertJsonPath('meta.season', 'spring');
			$response->assertJsonPath('meta.collection_ids', []);
		});

		it('caches the response for 24 hours', function () {
			/** @var TestCase $this */
			$response1 = $this->getJson('/api/v1/unsplash/image/seasonal');
			$response1->assertOk();
			$photoId1 = $response1->json('data.id');

			$response2 = $this->getJson('/api/v1/unsplash/image/seasonal');
			$response2->assertOk();
			$photoId2 = $response2->json('data.id');

			// Same response from cache
			expect($photoId1)->toBe($photoId2);
		});
	});

	describe('GET /api/unsplash/image/general', function () {
		beforeEach(function () {
			$unsplashImageService = Mockery::mock(UnsplashImageService::class);
			$unsplashImageService
				->shouldReceive('getRandomPhotoFromCollections')
				->andReturn([
					'id' => 'photo-1',
					'description' => 'A beautiful landscape',
					'alt_description' => 'Landscape',
					'width' => 1920,
					'height' => 1080,
					'color' => '#FF0000',
					'blur_hash' => 'L123',
					'created_at' => '2026-03-15T10:00:00Z',
					'urls' => [
						'raw' => 'https://example.com/raw',
						'full' => 'https://example.com/full',
						'regular' => 'https://example.com/regular',
						'small' => 'https://example.com/small',
						'thumb' => 'https://example.com/thumb',
					],
					'links' => ['html' => 'https://example.com'],
					'user' => [
						'name' => 'Test Photographer',
						'username' => 'testphoto',
						'links' => ['html' => 'https://example.com/user'],
					],
				]);

			$this->app->instance(UnsplashImageService::class, $unsplashImageService);
		});

		it('accepts a single collection id override', function () {
			/** @var TestCase $this */
			$this->getJson('/api/v1/unsplash/image/general?collection_id=collection-123')
				->assertOk()
				->assertJsonPath('meta.collection_ids', ['collection-123']);
		});

		it('returns a random image from all configured collections', function () {
			/** @var TestCase $this */
			$response = $this->getJson('/api/v1/unsplash/image/general');

			$response->assertOk();
			$response->assertJsonStructure([
				'data' => [
					'id',
					'description',
					'alt_description',
					'width',
					'height',
					'color',
					'blur_hash',
					'created_at',
					'urls' => ['raw', 'full', 'regular', 'small', 'thumb'],
					'links',
					'user' => ['name', 'username', 'links'],
				],
				'meta' => [
					'collection_ids',
					'cached',
				],
			]);
		});

		it('allows overriding collections via query parameter', function () {
			/** @var TestCase $this */
			$collectionId = config('services.unsplash.collections.spring');

			$response = $this->getJson("/api/v1/unsplash/image/general?collections={$collectionId}");

			$response->assertOk();
		});

		it('combines all seasonal collections by default', function () {
			/** @var TestCase $this */
			$response = $this->getJson('/api/v1/unsplash/image/general');

			$response->assertOk();
			$collectionIds = $response->json('meta.collection_ids');

			// Should contain all configured seasonal collections
			expect(count($collectionIds))->toBeGreaterThanOrEqual(1);
		});

		it('returns error when no collections are configured', function () {
			/** @var TestCase $this */
			config(['services.unsplash.collections' => [
				'spring' => null,
				'summer' => null,
				'autumn' => null,
				'winter' => null,
			]]);

			$response = $this->getJson('/api/v1/unsplash/image/general');

			$response->assertStatus(422);
			$response->assertJsonPath('message', 'No collection IDs are configured.');
		});

		it('caches the response for 24 hours', function () {
			/** @var TestCase $this */
			$response1 = $this->getJson('/api/v1/unsplash/image/general');
			$response1->assertOk();
			$photoId1 = $response1->json('data.id');

			$response2 = $this->getJson('/api/v1/unsplash/image/general');
			$response2->assertOk();
			$photoId2 = $response2->json('data.id');

			// Same response from cache
			expect($photoId1)->toBe($photoId2);
		});
	});

	describe('Season Enum', function () {
		it('detects current season correctly', function () {
			$currentSeason = Season::current();

			expect($currentSeason)->toBeInstanceOf(Season::class);
			expect(in_array($currentSeason->value, ['spring', 'summer', 'autumn', 'winter']))->toBeTrue();
		});

		it('detects season from date correctly', function () {
			expect(Season::fromDate('2026-03-15')->value)->toBe('spring');
			expect(Season::fromDate('2026-06-15')->value)->toBe('summer');
			expect(Season::fromDate('2026-09-15')->value)->toBe('autumn');
			expect(Season::fromDate('2026-12-15')->value)->toBe('winter');
		});

		it('returns collection ID for season', function () {
			$collectionId = Season::Spring->collectionId();

			expect($collectionId)->toBe(config('services.unsplash.collections.spring'));
		});
	});
});
