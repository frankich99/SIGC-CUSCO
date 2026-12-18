import type { OrigenMarca, TipoMarca } from '@/types/asistencia';
import {
    buscarMarcaPendiente,
    extraerDni,
    guardarMarcaEnCola,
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
    const dni = extraerDni(entrada.identificador);

    if (dni === null) {
        return { estado: 'dni_invalido' };
    }

    const existente = await buscarMarcaPendiente(
        entrada.cursoId,
        entrada.sesion,
        dni,
        entrada.tipo,
    );

    if (existente) {
        return { estado: 'ya_pendiente', marca: existente };
    }

    const marca = await guardarMarcaEnCola({
        curso_id: entrada.cursoId,
        sesion: entrada.sesion,
        identificador: entrada.identificador,
        tipo: entrada.tipo,
        origen: entrada.origen,
    });

    return { estado: 'guardada', marca };
}
