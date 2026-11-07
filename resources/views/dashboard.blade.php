<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Tai khoan khach hang
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <h3 class="text-lg font-semibold mb-4">Xin chao, {{ auth()->user()->name }}</h3>
                    <div class="flex flex-wrap gap-3">
                        <a class="inline-flex items-center px-4 py-2 bg-rose-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-rose-700" href="{{ url('/phim') }}">
                            Xem phim
                        </a>
                        <a class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50" href="{{ url('/ve-cua-toi') }}">
                            Ve cua toi
                        </a>
                        <a class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest hover:bg-gray-50" href="{{ route('profile.edit') }}">
                            Cap nhat tai khoan
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
