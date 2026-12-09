<x-layouts.app title="Students">
    <h1>Students</h1>
    <a href="{{ route('students.create') }}" class="btn">Create Student</a>

    <div class="form-group" style="margin-top: 1rem;">
        <label for="student-search">Search Students</label>
        <input type="search" id="student-search" placeholder="Search students...">
    </div>

    <table>
        <thead>
            <tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Actions</th></tr>
        </thead>
        <tbody id="student-table-body">
            {{-- Students will be loaded using Fetch API --}}
        </tbody>
    </table>

    <div id="student-pagination">
        <button type="button" id="student-previous" disabled>Previous</button>
        <span id="student-page">Page 1</span>
        <button type="button" id="student-next">Next</button>
    </div>

    <script>
    let currentStudentPage = 1;
    let lastStudentPage = 1;
    let studentController = null;
    let studentSearchTimeout;

    const studentTableBody = document.querySelector('#student-table-body');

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
            ?? '';
    }

    async function loadStudents(page = 1) {
        const search = document.querySelector('#student-search').value.trim();

        const params = new URLSearchParams({ page: page });
        if (search) params.set('search', search);

        if (studentController) studentController.abort();
        studentController = new AbortController();

        try {
            const response = await fetch(`/students/data?${params.toString()}`, {
                headers: { 'Accept': 'application/json' },
                signal: studentController.signal
            });

            if (!response.ok) {
                throw new Error(`Server error: ${response.status}`);
            }

            const data = await response.json();

            studentTableBody.innerHTML = renderStudents(data);

            currentStudentPage = data.current_page;
            lastStudentPage = data.last_page;
            updateStudentPagination(currentStudentPage, lastStudentPage);
        } catch (error) {
            if (error.name === "AbortError") return;

            studentTableBody.innerHTML =
                `<tr><td colspan="5">Something went wrong. Please try again.</td></tr>`;
            console.error(error);
        }
    }

    function renderStudents(data) {
        if (data.students.length === 0) {
            return `<tr><td colspan="5">No students found.</td></tr>`;
        }

        const csrfToken = getCsrfToken();
        let studentTableRows = '';

        data.students.forEach(student => {
            studentTableRows += `
                <tr>
                    <td>${student.id}</td>
                    <td>${escapeHtml(student.name)}</td>
                    <td>${escapeHtml(student.email)}</td>
                    <td>${escapeHtml(student.phone)}</td>
                    <td>
                        <a href="/students/${student.id}">View</a>
                        <a href="/students/${student.id}/edit">Edit</a>
                        <form action="/students/${student.id}" method="POST" class="inlineform"
                              onsubmit="return confirm('Are you sure you want to delete this record?')">
                            <input type="hidden" name="_token" value="${csrfToken}" autocomplete="off">
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit" class="btn">Delete</button>
                        </form>
                    </td>
                </tr>`;
        });
        return studentTableRows;
    }

    function updateStudentPagination(currentStudentPage, lastStudentPage) {
        const previousButton = document.querySelector("#student-previous");
        const nextButton = document.querySelector("#student-next");
        const pageLabel = document.querySelector("#student-page");

        previousButton.disabled = currentStudentPage === 1;
        nextButton.disabled = currentStudentPage >= lastStudentPage;
        pageLabel.textContent = `Page ${currentStudentPage}`;
    }

    document.addEventListener("DOMContentLoaded", function () {
        loadStudents(1);
    });

    document.querySelector("#student-next").addEventListener("click", function () {
        if (currentStudentPage < lastStudentPage) {
            loadStudents(currentStudentPage + 1);
        }
    });

    document.querySelector("#student-previous").addEventListener("click", function () {
        if (currentStudentPage > 1) {
            loadStudents(currentStudentPage - 1);
        }
    });

    document.querySelector("#student-search").addEventListener("input", function () {
        clearTimeout(studentSearchTimeout);
        studentSearchTimeout = setTimeout(() => loadStudents(1), 300);
    });
    </script>
</x-layouts.app>