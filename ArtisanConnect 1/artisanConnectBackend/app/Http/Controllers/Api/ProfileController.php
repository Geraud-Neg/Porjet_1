<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user()->load(['services', 'availabilities']);
        return response()->json([
            'status' => 'success',
            'user' => $user
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'job' => 'sometimes|string|max:255',
            'about' => 'sometimes|string',
            'location' => 'sometimes|string',
            'services' => 'sometimes|array',
            'availabilities' => 'sometimes|array',
        ]);

        if (isset($validated['name'])) $user->name = $validated['name'];
        if (isset($validated['job'])) $user->job = $validated['job'];
        if (isset($validated['about'])) $user->about = $validated['about'];
        if (isset($validated['location'])) $user->location = $validated['location'];

        // Handle Avatar Upload
        if ($request->hasFile('avatar')) {
            $path = $request->file('avatar')->store('avatars', 'public');
            $user->avatar = asset('storage/' . $path);
        }

        // Handle Portfolio Uploads
        if ($request->hasFile('portfolio_images')) {
            $portfolio = $user->portfolio ?? [];
            // Handle single or multiple file uploads for portfolio_images
            $files = is_array($request->file('portfolio_images')) 
                        ? $request->file('portfolio_images') 
                        : [$request->file('portfolio_images')];
            
            foreach ($files as $image) {
                $path = $image->store('portfolios', 'public');
                $portfolio[] = asset('storage/' . $path);
            }
            $user->portfolio = $portfolio;
        }

        $user->save();

        // Update Services
        if (isset($validated['services'])) {
            $user->services()->delete(); // Clear old ones
            foreach ($validated['services'] as $service) {
                $user->services()->create([
                    'name' => $service['name'],
                    'price' => $service['price'] ?? null,
                    'description' => $service['description'] ?? null
                ]);
            }
        }

        // Update Availabilities
        if (isset($validated['availabilities'])) {
            $user->availabilities()->delete(); // Clear old ones
            foreach ($validated['availabilities'] as $avail) {
                $user->availabilities()->create([
                    'day' => $avail['day'],
                    'is_available' => $avail['is_available'] ?? true,
                    'start_time' => $avail['start_time'] ?? null,
                    'end_time' => $avail['end_time'] ?? null
                ]);
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Profil mis à jour avec succès',
            'user' => $user->load(['services', 'availabilities'])
        ]);
    }
}
