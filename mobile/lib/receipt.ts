import { File, Paths } from 'expo-file-system';
import * as Sharing from 'expo-sharing';
import { Alert, Linking, Platform } from 'react-native';
import { API_BASE_URL } from '@/lib/api';

export async function downloadAndShareReceiptPdf(
  pagoId: number,
  numeroRecibo: string,
  token: string,
): Promise<void> {
  const url = `${API_BASE_URL}/payments/${pagoId}/receipt-pdf`;

  if (Platform.OS === 'web') {
    await Linking.openURL(url);
    return;
  }

  const safeName = (numeroRecibo || `recibo-${pagoId}`).replace(/[^A-Za-z0-9_-]+/g, '-');
  const destination = new File(Paths.cache, `${safeName}.pdf`);

  const downloaded = await File.downloadFileAsync(url, destination, {
    headers: {
      Authorization: `Bearer ${token}`,
      Accept: 'application/pdf',
    },
    idempotent: true,
  });

  const canShare = await Sharing.isAvailableAsync();
  if (!canShare) {
    Alert.alert('Recibo descargado', 'El recibo se guardó en tu dispositivo.');
    return;
  }

  await Sharing.shareAsync(downloaded.uri, {
    mimeType: 'application/pdf',
    dialogTitle: `Recibo ${numeroRecibo}`,
    UTI: 'com.adobe.pdf',
  });
}
