<?php

namespace App\Http\Controllers\Api;

use App\Enums\Season;
use App\Http\Controllers\Controller;
use App\Http\Requests\FetchGeneralUnsplashImageRequest;
use App\Http\Requests\FetchSeasonalUnsplashImageRequest;
use App\Http\Requests\FetchUnsplashImageRequest;
use App\Services\Unsplash\UnsplashImageService;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;
use Unsplash\Exception as UnsplashException;

class ImageController extends Controller
{
	public function collections(): JsonResponse
	{
		$collections = collect(config('services.unsplash.additional_collections', []))
			->map(fn (string $id, string $key): array => ['key' => $key, 'id' => $id])
			->values();

		return response()->json(['data' => $collections]);
	}

	public function index(FetchUnsplashImageRequest $request, UnsplashImageService $unsplashImageService): JsonResponse
	{
		$validated = $request->validated();
		$collectionIds = $validated['collection_ids'] ?? [];

		if (isset($validated['collection_id'])) {
			$collectionIds[] = $validated['collection_id'];
		}

		if ($collectionIds === []) {
			$collectionIds = config('services.unsplash.collection_ids', []);
		}
		$page = $validated['page'] ?? 1;
		$perPage = $validated['per_page'] ?? 30;

		if ($collectionIds === []) {
			return response()->json([
				'message' => 'No Unsplash collection IDs were provided.',
			], 422);
		}

		try {
			$images = $unsplashImageService->getImagesFromCollections($collectionIds, $page, $perPage);

			return response()->json($images);
		} catch (InvalidArgumentException $exception) {
			return response()->json([
				'message' => $exception->getMessage(),
			], 422);
		} catch (UnsplashException $exception) {
			return response()->json([
				'message' => 'Unsplash request failed.',
				'errors' => $exception->getArray(),
			], 502);
		} catch (\Throwable $exception) {
			report($exception);

			return response()->json([
				'message' => 'Unable to fetch images from Unsplash.',
			], 502);
		}
	}

	/**
	 * Get a random seasonal image based on the current date or specified season.
	 * Supports 24-hour caching.
	 */
	public function seasonal(FetchSeasonalUnsplashImageRequest $request, UnsplashImageService $unsplashImageService): JsonResponse
	{
		try {
			$validated = $request->validated();

			// Determine the season (use provided season or detect current)
			$season = blank($validated['season'] ?? null)
				? Season::current()
				: Season::from($validated['season']);

			// Get collection IDs from request or fall back to season default
			$collectionIds = $validated['collection_ids'] ?? [];

			$useCollections = true;
			if (blank($collectionIds)) {
				$collectionId = $season->collectionId();

				if (blank($collectionId)) {
					// No collection configured - fall back to random photo without collection filter
					$useCollections = false;
				} else {
					$collectionIds = [$collectionId];
				}
			}

			// Cache key based on season and collection IDs (or 'random' fallback)
			$cacheKey = $useCollections
				? "unsplash:seasonal:{$season->value}:" . md5(implode(',', $collectionIds))
				: "unsplash:seasonal:{$season->value}:random";
			$fresh = (bool) ($validated['fresh'] ?? false);
			$cacheKey = $fresh ? null : $cacheKey;
			$ttlSeconds = $fresh ? 0 : 24 * 60 * 60;

			$image = $useCollections
				? $unsplashImageService->getRandomPhotoFromCollections(
					$collectionIds,
					[],
					$cacheKey,
					$ttlSeconds
				)
				: $unsplashImageService->getRandomPhoto(
					['query' => $season->value],
					$cacheKey,
					$ttlSeconds
				);

			return response()->json([
				'data' => $image,
				'meta' => [
					'season' => $season->value,
					'collection_ids' => $collectionIds,
					'cached' => ! $fresh,
				],
			]);
		} catch (InvalidArgumentException $exception) {
			return response()->json([
				'message' => $exception->getMessage(),
			], 422);
		} catch (UnsplashException $exception) {
			return response()->json([
				'message' => 'Unsplash request failed.',
				'errors' => $exception->getArray(),
			], 502);
		} catch (\Throwable $exception) {
			report($exception);

			return response()->json([
				'message' => 'Unable to fetch seasonal image from Unsplash.',
			], 502);
		}
	}

	/**
	 * Get a random image from all configured collections.
	 * Supports 24-hour caching.
	 */
	public function general(FetchGeneralUnsplashImageRequest $request, UnsplashImageService $unsplashImageService): JsonResponse
	{
		try {
			$validated = $request->validated();

			// Get collection IDs from request or use all configured collections
			$collectionIds = $validated['collection_ids'] ?? [];

			if (blank($collectionIds)) {
				// Combine all seasonal collections
				$collectionIds = array_filter([
					Season::Spring->collectionId(),
					Season::Summer->collectionId(),
					Season::Autumn->collectionId(),
					Season::Winter->collectionId(),
				]);

				if (blank($collectionIds)) {
					return response()->json([
						'message' => 'No collection IDs are configured.',
					], 422);
				}

				$collectionIds = array_values($collectionIds);
			}

			// Cache key for general images
			$cacheKey = 'unsplash:general:' . md5(implode(',', $collectionIds));
			$fresh = (bool) ($validated['fresh'] ?? false);
			$cacheKey = $fresh ? null : $cacheKey;
			$ttlSeconds = $fresh ? 0 : 24 * 60 * 60;

			$image = $unsplashImageService->getRandomPhotoFromCollections(
				$collectionIds,
				[],
				$cacheKey,
				$ttlSeconds
			);

			return response()->json([
				'data' => $image,
				'meta' => [
					'collection_ids' => $collectionIds,
					'cached' => ! $fresh,
				],
			]);
		} catch (InvalidArgumentException $exception) {
			return response()->json([
				'message' => $exception->getMessage(),
			], 422);
		} catch (UnsplashException $exception) {
			return response()->json([
				'message' => 'Unsplash request failed.',
				'errors' => $exception->getArray(),
			], 502);
		} catch (\Throwable $exception) {
			report($exception);

			return response()->json([
				'message' => 'Unable to fetch general image from Unsplash.',
			], 502);
		}
	}
}
