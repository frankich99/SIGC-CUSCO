import type { OrigenMarca, TipoMarca } from '@/types/asistencia';
import {
    encolarMarcaAtomica,
    extraerDni,
    type MarcaEnCola,
} from './colaMarcas';

export interface EntradaMarcaSinConexion {
    cursoId: number;
    sesion: number;
    identificador: string;
    tipo: TipoMarca;
    origen: OrigenMarca;
}

export type ResultadoEncoladoOffline =
    | { estado: 'guardada'; marca: MarcaEnCola }
    | { estado: 'ya_pendiente'; marca: MarcaEnCola }
    | { estado: 'dni_invalido' };

export async function encolarMarcaSinConexion(
    entrada: EntradaMarcaSinConexion,
): Promise<ResultadoEncoladoOffline> {
    if (extraerDni(entrada.identificador) === null) {
        return { estado: 'dni_invalido' };
    }

    return encolarMarcaAtomica({
        curso_id: entrada.cursoId,
        sesion: entrada.sesion,
        identificador: entrada.identificador,
        tipo: entrada.tipo,
        origen: entrada.origen,
    });
}
