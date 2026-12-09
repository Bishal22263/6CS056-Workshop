<x-layouts.app title="Courses">

    <h1>Courses</h1>

    <a href="{{ route('courses.create') }}" class="btn">Create Course</a>

    <div class="form-group" style="margin-top: 1rem;">
        <label for="course-search">Search Courses</label>
        <input type="search" id="course-search" placeholder="Search by course name...">
    </div>

    <table>
        <thead>
            <tr><th>ID</th><th>Name</th><th>Duration</th><th>Fee</th><th>Difficulty</th><th>Active</th><th>Actions</th></tr>
        </thead>
        <tbody id="course-results">
            @forelse($courses as $course)
                <tr>
                    <td>{{ $course->id }}</td>
                    <td>{{ $course->name }}</td>
                    <td>{{ $course->duration }} weeks</td>
                    <td>{{ number_format($course->fee, 2) }}</td>
                    <td>{{ $course->difficulty }}</td>
                    <td>{{ $course->is_active ? 'Yes' : 'No' }}</td>
                    <td>
                        <a href="{{ route('courses.show', $course) }}">View</a>
                        <a href="{{ route('courses.edit', $course) }}">Edit</a>
                        <x-delete-form :action="route('courses.destroy', $course)" />
                    </td>
                </tr>
            @empty
                <tr><td colspan="7">No courses found.</td></tr>
            @endforelse
        </tbody>
    </table>

    <script>
    const searchInput = document.querySelector('#course-search');
    const courseResults = document.querySelector('#course-results');

    let searchTimeout;
    let courseController = null;

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function getCsrfToken() {
        return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            ?? document.querySelector('meta[name="csrftoken"]')?.getAttribute('content')
            ?? document.querySelector('input[name="_token"]')?.value
            ?? '';
    }

    async function searchCourses(search) {
        // Abort the previous request
        if (courseController) courseController.abort();
        courseController = new AbortController();

        const params = new URLSearchParams({ search: search });

        try {
            const response = await fetch(`/courses/search?${params.toString()}`, {
                headers: { 'Accept': 'application/json' },
                signal: courseController.signal
            });

            if (!response.ok) {
                throw new Error(`Server error: ${response.status}`);
            }

            const courses = await response.json();

            if (courses.length === 0) {
                courseResults.innerHTML = `<tr><td colspan="7">No courses found.</td></tr>`;
                return;
            }

            courseResults.innerHTML = courses.map(buildTableRow).join('');
        } catch (error) {
            if (error.name === 'AbortError') return; // cancelled on purpose
            courseResults.innerHTML =
                `<tr><td colspan="7">Something went wrong. Please try again.</td></tr>`;
            console.error(error);
        }
    }

    // Debounced input listener
    searchInput.addEventListener('input', function () {
        clearTimeout(searchTimeout);
        const value = this.value.trim();
        searchTimeout = setTimeout(() => searchCourses(value), 300);
    });

    function buildTableRow(course) {
        const csrfToken = getCsrfToken();
        const fee = Number(course.fee).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });

        return `
            <tr>
                <td>${course.id}</td>
                <td>${escapeHtml(course.name)}</td>
                <td>${course.duration} weeks</td>
                <td>${fee}</td>
                <td>${escapeHtml(course.difficulty)}</td>
                <td>${course.is_active ? 'Yes' : 'No'}</td>
                <td>
                    <a href="/courses/${course.id}">View</a>
                    <a href="/courses/${course.id}/edit">Edit</a>
                    <form action="/courses/${course.id}" method="POST" class="inlineform"
                          onsubmit="return confirm('Are you sure you want to delete this record?')">
                        <input type="hidden" name="_token" value="${csrfToken}" autocomplete="off">
                        <input type="hidden" name="_method" value="DELETE">
                        <button type="submit" class="btn">Delete</button>
                    </form>
                </td>
            </tr>`;
    }
    </script>
</x-layouts.app>