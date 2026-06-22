<?php

namespace Asimnet\WbaFilament\Contracts;

/**
 * Contract for resolving contact information from phone numbers.
 *
 * Implement this interface in your application to provide user information
 * in the Chat Center based on phone numbers.
 *
 * Example implementation:
 *
 * class UserContactResolver implements ContactResolverContract
 * {
 *     public function resolve(string $phone): ?array
 *     {
 *         $user = User::where('phone', $phone)
 *             ->orWhere('phone', ltrim($phone, '+'))
 *             ->first();
 *
 *         if (!$user) {
 *             return null;
 *         }
 *
 *         return [
 *             'name' => $user->full_name,
 *             'avatar_url' => $user->avatar_url,
 *             'url' => \App\Filament\Resources\UserResource::getUrl('edit', ['record' => $user]),
 *             'identifier' => $user->id,
 *             'metadata' => [
 *                 'email' => $user->email,
 *                 'member_since' => $user->created_at->format('Y-m-d'),
 *             ],
 *         ];
 *     }
 *
 *     public function resolveMany(array $phones): array
 *     {
 *         $users = User::whereIn('phone', $phones)
 *             ->orWhereIn('phone', array_map(fn($p) => ltrim($p, '+'), $phones))
 *             ->get()
 *             ->keyBy('phone');
 *
 *         $results = [];
 *         foreach ($phones as $phone) {
 *             $user = $users->get($phone) ?? $users->get(ltrim($phone, '+'));
 *             $results[$phone] = $user ? [
 *                 'name' => $user->full_name,
 *                 'avatar_url' => $user->avatar_url,
 *                 'url' => route('filament.admin.resources.users.edit', $user),
 *                 'identifier' => $user->id,
 *             ] : null;
 *         }
 *
 *         return $results;
 *     }
 * }
 */
interface ContactResolverContract
{
    /**
     * Resolve contact information for a single phone number.
     *
     * @param  string  $phone  The phone number (may include country code with or without +)
     * @return array{name: string, avatar_url: ?string, url: ?string, identifier: mixed, metadata?: array}|null
     */
    public function resolve(string $phone): ?array;

    /**
     * Resolve contact information for multiple phone numbers.
     *
     * This method is called when loading chat lists to optimize database queries.
     * Implement bulk fetching to avoid N+1 queries.
     *
     * @param  array<string>  $phones  Array of phone numbers
     * @return array<string, array{name: string, avatar_url: ?string, url: ?string, identifier: mixed, metadata?: array}|null>
     *                                 Keyed by phone number
     */
    public function resolveMany(array $phones): array;
}
