<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use App\Models\Genre;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class MovieController extends Controller
{
    private array $directors = [
        'Cathy Garcia-Sampana',
        'Antoinette Jadaone',
        'Jerrold Tarog',
        'Erik Matti',
    ];

    public function index(Request $request)
    {
        $search = $request->query('search');
        $genre = $request->query('genre', 'all');
        $sort = $request->query('sort', 'title');

        if (! in_array($sort, ['title', 'director'])) {
            $sort = 'title';
        }

        $query = Movie::with('genre');

        if ($search) {
            $query->where('title', 'like', "%{$search}%");
        }

        if ($genre !== 'all' && $genre !== null && $genre !== '') {
            $query->where('genre_id', $genre);
        }


        $movies = $query->paginate(6)->withQueryString();
        $genres = Genre::all();

        return view('movies.index', compact(
            'movies',
            'genres',
            'search',
            'genre',
            'sort'
        ));
    }

    public function create()
    {
        Gate::authorize('create', Movie::class);

        return view('movies.create', [
            'directors' => $this->directors,
            'genres' => Genre::all(),
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Movie::class);

        $validated = $request->validate([
            'title' => 'required|max:255',
            'director' => 'required|in:' . implode(',', $this->directors),
            'genre_id' => 'required|exists:genres,id',
            'year' => 'required|numeric|min:1900|max:2026',
        ]);

        Movie::create($validated);

        return redirect()->route('movies.index')
            ->with('success', 'Movie added successfully.');
    }

    public function show(Movie $movie)
    {
        return view('movies.show', ['item' => $movie]);
    }

    public function edit(Movie $movie)
    {
        Gate::authorize('update', $movie);

        $genres = Genre::all();

        return view('movies.edit', compact('movie', 'genres'))
            ->with('directors', $this->directors);
    }

    public function update(Request $request, Movie $movie)
    {
        Gate::authorize('update', $movie);

        $validated = $request->validate([
            'title' => 'required|max:255',
            'director' => 'required|in:' . implode(',', $this->directors),
            'genre_id' => 'required|exists:genres,id',
            'year' => 'required|numeric|min:1900|max:2026',
        ]);

        $movie->update($validated);

        Log::info('Movie updated', [
            'id' => $movie->id,
        ]);

        return redirect()->route('movies.index')
            ->with('success', 'Movie updated successfully.');
    }

    public function destroy(Movie $movie)
    {
        Gate::authorize('delete', $movie);

        abort_if($movie->genre->movies()->count() === 1, 403);

        $movie->delete();

        return redirect()->route('movies.index')
            ->with('success', 'Movie deleted successfully.');
    }

    public function featured()
    {
        $item = Movie::findOrFail(1);

        return view('movies.featured', ['item' => $item]);
    }
}
