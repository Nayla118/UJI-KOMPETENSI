package com.naylaaisyah.traveloapp.ui.screens.favorites

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.naylaaisyah.traveloapp.data.models.WishlistEntry
import com.naylaaisyah.traveloapp.data.models.WishlistTypes
import com.naylaaisyah.traveloapp.data.repository.WishlistPage
import com.naylaaisyah.traveloapp.data.repository.WishlistRepository
import com.naylaaisyah.traveloapp.data.wishlist.WishlistStore
import com.naylaaisyah.traveloapp.data.wishlist.WishlistToggleResult
import com.naylaaisyah.traveloapp.data.wishlist.WishlistToggleState
import com.naylaaisyah.traveloapp.data.wishlist.mergeWishlistPage
import com.naylaaisyah.traveloapp.util.Resource
import com.naylaaisyah.traveloapp.util.SessionManager
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableSharedFlow
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.SharedFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asSharedFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch
import javax.inject.Inject

data class FavoritesUiState(
    val destinationEntries: List<WishlistEntry> = emptyList(),
    val packageEntries: List<WishlistEntry> = emptyList(),
    val isLoading: Boolean = false,
    val error: String? = null,
    // Incremental pagination: each tab pages independently so one large list
    // does not hold the other back.
    val destinationPage: Int = 1,
    val packagePage: Int = 1,
    val destinationHasMore: Boolean = false,
    val packageHasMore: Boolean = false,
    val isLoadingMoreDestinations: Boolean = false,
    val isLoadingMorePackages: Boolean = false
) {
    val isEmpty: Boolean
        get() = destinationEntries.isEmpty() && packageEntries.isEmpty()
}

sealed interface WishlistEvent {
    data object RequiresLogin : WishlistEvent

    data class Message(val text: String) : WishlistEvent
}

/**
 * One ViewModel for the Favorites screen and for heart buttons. Heart buttons
 * never call [loadFavorites], so catalog screens do not fetch the list unless
 * the traveller opens Favorit Saya.
 */
@HiltViewModel
class WishlistViewModel @Inject constructor(
    private val store: WishlistStore,
    private val repository: WishlistRepository,
    private val sessionManager: SessionManager
) : ViewModel() {

    val toggleState: StateFlow<WishlistToggleState> = store.state

    private val _favorites = MutableStateFlow(FavoritesUiState())
    val favorites: StateFlow<FavoritesUiState> = _favorites.asStateFlow()

    private val _events = MutableSharedFlow<WishlistEvent>(extraBufferCapacity = 8)
    val events: SharedFlow<WishlistEvent> = _events.asSharedFlow()

    fun loadFavorites() {
        val token = sessionManager.authToken?.takeIf { it.isNotBlank() }
        if (token == null) {
            _events.tryEmit(WishlistEvent.RequiresLogin)
            return
        }

        viewModelScope.launch {
            _favorites.value = _favorites.value.copy(isLoading = true, error = null)

            val destinations = repository.getWishlist(
                token = token,
                type = WishlistTypes.DESTINATION,
                page = 1,
                perPage = PAGE_SIZE
            )
            val packages = repository.getWishlist(
                token = token,
                type = WishlistTypes.TOUR_PACKAGE,
                page = 1,
                perPage = PAGE_SIZE
            )

            val error = when {
                destinations is Resource.Error -> destinations.message
                packages is Resource.Error -> packages.message
                else -> null
            }

            val destinationPage = (destinations as? Resource.Success<WishlistPage>)?.data
            val packagePage = (packages as? Resource.Success<WishlistPage>)?.data

            _favorites.value = FavoritesUiState(
                destinationEntries = destinationPage?.items.orEmpty(),
                packageEntries = packagePage?.items.orEmpty(),
                isLoading = false,
                error = error,
                destinationPage = 1,
                packagePage = 1,
                destinationHasMore = destinationPage?.hasMore == true,
                packageHasMore = packagePage?.hasMore == true
            )
        }
    }

    /** Appends the next destination page; no-op while loading or at the end. */
    fun loadMoreDestinations() {
        val state = _favorites.value

        if (state.isLoadingMoreDestinations || !state.destinationHasMore) return

        val token = sessionManager.authToken?.takeIf { it.isNotBlank() } ?: return

        viewModelScope.launch {
            _favorites.value = state.copy(isLoadingMoreDestinations = true)

            when (val result = repository.getWishlist(
                token = token,
                type = WishlistTypes.DESTINATION,
                page = state.destinationPage + 1,
                perPage = PAGE_SIZE
            )) {
                is Resource.Success -> {
                    val page = result.data!!
                    _favorites.value = _favorites.value.copy(
                        destinationEntries = mergeWishlistPage(
                            _favorites.value.destinationEntries,
                            page.items
                        ),
                        destinationPage = state.destinationPage + 1,
                        destinationHasMore = page.hasMore,
                        isLoadingMoreDestinations = false
                    )
                }
                is Resource.Error -> {
                    _favorites.value = _favorites.value.copy(
                        isLoadingMoreDestinations = false,
                        error = result.message
                    )
                }
                else -> {
                    _favorites.value = _favorites.value.copy(isLoadingMoreDestinations = false)
                }
            }
        }
    }

    /** Appends the next tour-package page; no-op while loading or at the end. */
    fun loadMorePackages() {
        val state = _favorites.value

        if (state.isLoadingMorePackages || !state.packageHasMore) return

        val token = sessionManager.authToken?.takeIf { it.isNotBlank() } ?: return

        viewModelScope.launch {
            _favorites.value = state.copy(isLoadingMorePackages = true)

            when (val result = repository.getWishlist(
                token = token,
                type = WishlistTypes.TOUR_PACKAGE,
                page = state.packagePage + 1,
                perPage = PAGE_SIZE
            )) {
                is Resource.Success -> {
                    val page = result.data!!
                    _favorites.value = _favorites.value.copy(
                        packageEntries = mergeWishlistPage(
                            _favorites.value.packageEntries,
                            page.items
                        ),
                        packagePage = state.packagePage + 1,
                        packageHasMore = page.hasMore,
                        isLoadingMorePackages = false
                    )
                }
                is Resource.Error -> {
                    _favorites.value = _favorites.value.copy(
                        isLoadingMorePackages = false,
                        error = result.message
                    )
                }
                else -> {
                    _favorites.value = _favorites.value.copy(isLoadingMorePackages = false)
                }
            }
        }
    }

    fun toggle(itemType: String, itemId: Int, serverValue: Boolean) {
        viewModelScope.launch {
            when (val result = store.toggle(itemType, itemId, serverValue)) {
                is WishlistToggleResult.RequiresLogin ->
                    _events.emit(WishlistEvent.RequiresLogin)

                is WishlistToggleResult.Error ->
                    _events.emit(WishlistEvent.Message(result.message))

                is WishlistToggleResult.Success -> Unit
            }
        }
    }

    fun remove(entry: WishlistEntry) {
        viewModelScope.launch {
            when (val result = store.remove(entry.id, entry.itemType, entry.itemId)) {
                is WishlistToggleResult.RequiresLogin ->
                    _events.emit(WishlistEvent.RequiresLogin)

                is WishlistToggleResult.Error ->
                    _events.emit(WishlistEvent.Message(result.message))

                is WishlistToggleResult.Success -> {
                    _favorites.value = _favorites.value.copy(
                        destinationEntries = _favorites.value.destinationEntries
                            .filterNot { it.id == entry.id },
                        packageEntries = _favorites.value.packageEntries
                            .filterNot { it.id == entry.id }
                    )
                }
            }
        }
    }

    fun clearError() {
        _favorites.value = _favorites.value.copy(error = null)
    }

    private companion object {
        const val PAGE_SIZE = 20
    }
}
