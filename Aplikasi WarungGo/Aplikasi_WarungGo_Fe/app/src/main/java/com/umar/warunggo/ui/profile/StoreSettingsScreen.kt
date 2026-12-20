package com.umar.warunggo.ui.profile

import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.filled.Save
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import kotlinx.coroutines.launch
import com.umar.warunggo.data.api.RetrofitClient
import com.umar.warunggo.data.api.UpdateStoreRequest
import com.umar.warunggo.data.session.SessionManager
import com.umar.warunggo.ui.components.DropdownField

// Opsi kategori bisnis
private val businessCategories = listOf(
    "Toko Kelontong & Sembako",
    "Warung Kelontong & Sembako",
)

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun StoreSettingsScreen(
    onBackClick: () -> Unit,
    modifier: Modifier = Modifier
) {
    val currentStore = SessionManager.getUser()?.storeInfo
    var storeName by remember { mutableStateOf(currentStore?.storeName ?: "") }
    var address by remember { mutableStateOf(currentStore?.address.orEmpty()) }
    var phone by remember { mutableStateOf(currentStore?.phone.orEmpty()) }
    var category by remember { mutableStateOf(currentStore?.category ?: businessCategories.first()) }
    var operationalHours by remember { mutableStateOf(currentStore?.operationalHours.orEmpty()) }
    var categoryExpanded by remember { mutableStateOf(false) }
    var isSaving by remember { mutableStateOf(false) }
    var error by remember { mutableStateOf<String?>(null) }
    var successMessage by remember { mutableStateOf<String?>(null) }
    val scope = rememberCoroutineScope()

    Scaffold(
        topBar = {
            TopAppBar(
                title = { Text("Edit Informasi Warung", fontWeight = FontWeight.Bold) },
                navigationIcon = {
                    IconButton(onClick = onBackClick) {
                        Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "Kembali")
                    }
                }
            )
        },
        modifier = modifier
    ) { padding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .padding(16.dp)
                .verticalScroll(rememberScrollState()),
            verticalArrangement = Arrangement.spacedBy(16.dp)
        ) {
            OutlinedTextField(
                value = storeName,
                onValueChange = { storeName = it },
                label = { Text("Nama Warung") },
                modifier = Modifier.fillMaxWidth(),
                singleLine = true
            )

            OutlinedTextField(
                value = address,
                onValueChange = { address = it },
                label = { Text("Alamat") },
                modifier = Modifier.fillMaxWidth(),
                minLines = 3
            )

            OutlinedTextField(
                value = phone,
                onValueChange = { phone = it },
                label = { Text("Nomor Telepon") },
                modifier = Modifier.fillMaxWidth(),
                singleLine = true
            )

            // Dropdown Kategori Bisnis
            DropdownField(
                value = category,
                options = businessCategories,
                onValueChange = { category = it },
                label = "Kategori Bisnis",
                optionLabel = { it },
                expanded = categoryExpanded,
                onExpandedChange = { categoryExpanded = it }
            )

            // Jam operasional diisi bebas oleh owner sesuai kondisi warung.
            OutlinedTextField(
                value = operationalHours,
                onValueChange = { operationalHours = it },
                label = { Text("Jam Operasional") },
                placeholder = { Text("Contoh: Senin-Sabtu 07.00 - 21.00") },
                modifier = Modifier.fillMaxWidth(),
                singleLine = false,
                minLines = 1
            )

            error?.let {
                Text(text = it, color = MaterialTheme.colorScheme.error)
            }

            successMessage?.let {
                Text(text = it, color = MaterialTheme.colorScheme.primary)
            }

            Button(
                onClick = {
                    scope.launch {
                        isSaving = true
                        error = null
                        successMessage = null

                        try {
                            val response = RetrofitClient.instance.updateStore(
                                UpdateStoreRequest(
                                    storeName = storeName,
                                    address = address,
                                    phone = phone,
                                    category = category,
                                    operationalHours = operationalHours
                                )
                            )

                            if (response.isSuccessful) {
                                successMessage = "Informasi warung berhasil disimpan"

                                val responseStore = response.body()?.data

                                SessionManager.getUser()?.let { currentUser ->
                                    val existingStore = currentUser.storeInfo
                                    val updatedStore = existingStore?.copy(
                                        storeName = storeName,
                                        name = storeName,
                                        address = address,
                                        phone = phone,
                                        category = category,
                                        operationalHours = operationalHours
                                    ) ?: com.umar.warunggo.data.model.StoreInfo(
                                        name = storeName,
                                        storeName = storeName,
                                        address = address,
                                        phone = phone,
                                        category = category,
                                        operationalHours = operationalHours,
                                        isActive = true
                                    )

                                    // Perbarui Session Lokal
                                    SessionManager.setSession(
                                        user = currentUser.copy(storeInfo = updatedStore),
                                        token = SessionManager.token.value ?: ""
                                    )
                                }

                                kotlinx.coroutines.delay(1000)

                                onBackClick()

                            } else {
                                // Ambil error dari errorBody()
                                val errorJson = response.errorBody()?.string()
                                error = if (!errorJson.isNullOrEmpty()) {
                                    "Gagal (${response.code()}): $errorJson"
                                } else {
                                    "Gagal menyimpan informasi warung"
                                }
                            }
                        } catch (exception: Exception) {
                            error = exception.message ?: "Terjadi kesalahan koneksi"
                        } finally {
                            isSaving = false
                        }
                    }
                },
                enabled = !isSaving,
                modifier = Modifier.fillMaxWidth()
            ) {
                if (isSaving) {
                    CircularProgressIndicator(
                        modifier = Modifier.size(18.dp),
                        strokeWidth = 2.dp,
                        color = MaterialTheme.colorScheme.onPrimary
                    )
                    Spacer(modifier = Modifier.width(8.dp))
                    Text("Menyimpan...")
                } else {
                    Icon(Icons.Default.Save, contentDescription = null)
                    Spacer(modifier = Modifier.width(8.dp))
                    Text("Simpan Perubahan")
                }
            }
        }
    }
}